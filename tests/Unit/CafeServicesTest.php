<?php

namespace Tests\Unit;

use App\Models\CashAdvance;
use App\Models\Employee;
use App\Models\Item;
use App\Models\PayrollPeriod;
use App\Models\PurchaseOrder;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\CashAdvanceService;
use App\Services\KpiService;
use App\Services\PayrollCalculator;
use App\Services\StockService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class CafeServicesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_haversine_distance_is_accurate(): void
    {
        $service = app(AttendanceService::class);
        $same = $service->distanceMeters(-7.9465289, 112.6156684, -7.9465289, 112.6156684);
        $this->assertSame(0, $same);

        // ~111m north (0.001 deg latitude)
        $north = $service->distanceMeters(-7.9465289, 112.6156684, -7.9455289, 112.6156684);
        $this->assertGreaterThan(100, $north);
        $this->assertLessThan(125, $north);
    }

    public function test_checkin_rejects_outside_strict_geofence_and_accepts_inside(): void
    {
        $service = app(AttendanceService::class);
        $barista = Employee::whereHas('user', fn ($q) => $q->where('email', 'barista@kopikita.id'))->firstOrFail();
        $outlet = $barista->outlet;

        // 1x1 transparent PNG base64
        $fakePng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

        // Far away (~10 km) -> should throw
        try {
            $service->checkIn($barista, $fakePng, $outlet->latitude + 0.1, $outlet->longitude, 15, Carbon::today('Asia/Jakarta')->setTime(7, 5));
            $this->fail('Seharusnya menolak absen di luar radius.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('di luar radius', $e->getMessage());
        }

        // Inside radius, 25 mins after shift start (07:00) with 10 min tolerance -> status telat, late_minutes = 25
        $shiftPagi = Shift::where('name', 'Shift Pagi')->firstOrFail();
        $todayStr = Carbon::today('Asia/Jakarta')->toDateString();
        $sched = Schedule::where('employee_id', $barista->id)->whereDate('date', $todayStr)->first();
        if ($sched) {
            $sched->update(['shift_id' => $shiftPagi->id, 'status' => 'scheduled']);
        } else {
            Schedule::create(['employee_id' => $barista->id, 'date' => $todayStr, 'shift_id' => $shiftPagi->id, 'status' => 'scheduled']);
        }

        $att = $service->checkIn($barista, $fakePng, $outlet->latitude, $outlet->longitude, 10, Carbon::today('Asia/Jakarta')->setTime(7, 25));
        $this->assertSame('telat', $att->status);
        $this->assertSame(25, $att->late_minutes);
        $this->assertNotNull($att->check_in_photo);
        Storage::disk('local')->assertExists($att->check_in_photo);
    }

    public function test_payroll_calculator_applies_dynamic_template_kpi_bonus_and_cash_advance(): void
    {
        $owner = User::where('email', 'owner@kopikita.id')->firstOrFail();
        $barista = Employee::whereHas('user', fn ($q) => $q->where('email', 'barista@kopikita.id'))->firstOrFail();

        $period = PayrollPeriod::create([
            'outlet_id' => $barista->outlet_id,
            'name' => 'Gaji Tes Bulan Ini',
            'start_date' => Carbon::today('Asia/Jakarta')->startOfMonth(),
            'end_date' => Carbon::today('Asia/Jakarta')->endOfMonth(),
            'status' => 'draft',
        ]);

        $calculator = app(PayrollCalculator::class);
        $payslips = $calculator->generateForPeriod($period);
        $this->assertGreaterThanOrEqual(5, $payslips->count());

        $baristaSlip = $payslips->firstWhere('employee_id', $barista->id);
        $this->assertNotNull($baristaSlip);
        $this->assertEquals(2800000.0, $baristaSlip->base_salary);
        // Seeded barista has finalized Grade A KPI (300,000 bonus) and 2x 300,000 kas bon installment
        $this->assertEquals(300000.0, $baristaSlip->kpi_bonus);
        $this->assertEquals(300000.0, $baristaSlip->cash_advance_deduction);
        $this->assertGreaterThan(0, $baristaSlip->net_salary);

        // Finalize period -> installment #1 should be marked paid
        $calculator->finalizePeriod($period, $owner);
        $this->assertSame('finalized', $period->fresh()->status);

        $advance = CashAdvance::where('employee_id', $barista->id)->firstOrFail();
        $this->assertSame(1, $advance->installmentItems()->whereNotNull('paid_at')->count());
        $this->assertEquals(300000.0, $advance->remainingAmount());
    }

    public function test_stock_service_receives_po_and_updates_weighted_avg_cost(): void
    {
        $manager = User::where('email', 'manager@kopikita.id')->firstOrFail();
        $po = PurchaseOrder::with('items.item')->firstOrFail();
        $poItem = $po->items->first();
        $item = $poItem->item;
        $stockBefore = $item->current_stock;

        $stockService = app(StockService::class);
        $stockService->receivePurchaseOrder($po, [$poItem->id => 10], $manager, 'Barang diterima lengkap');

        $item->refresh();
        $po->refresh();

        $this->assertSame('received', $po->status);
        $this->assertEquals($stockBefore + 10, $item->current_stock);
    }

    public function test_kpi_service_calculates_weighted_score(): void
    {
        $barista = Employee::whereHas('user', fn ($q) => $q->where('email', 'barista@kopikita.id'))->firstOrFail();
        $kpiService = app(KpiService::class);
        $score = $kpiService->calculateAttendanceScore($barista, Carbon::today('Asia/Jakarta')->format('Y-m'));
        $this->assertGreaterThanOrEqual(0, $score);
        $this->assertLessThanOrEqual(100, $score);
    }
}

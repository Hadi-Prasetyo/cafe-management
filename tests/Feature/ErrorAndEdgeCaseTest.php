<?php

namespace Tests\Feature;

use App\Models\CashAdvance;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\KpiIndicator;
use App\Models\LeaveType;
use App\Models\PayrollPeriod;
use App\Models\Position;
use App\Models\PurchaseOrder;
use App\Models\Schedule;
use App\Models\User;
use App\Services\PayrollCalculator;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ErrorAndEdgeCaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_invalid_login_shows_indonesian_error(): void
    {
        $response = $this->post('/login', [
            'email' => 'owner@kopikita.id',
            'password' => 'salah-banget',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_duplicate_checkin_and_checkout_without_checkin_are_rejected(): void
    {
        $barista = User::where('email', 'barista@kopikita.id')->firstOrFail();
        $outlet = $barista->employee->outlet;
        $fakePng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

        // Check-out before check-in must fail cleanly with flash error
        $this->actingAs($barista)->post(route('attendance.checkout.store'), [
            'photo' => $fakePng,
            'latitude' => $outlet->latitude,
            'longitude' => $outlet->longitude,
        ])->assertSessionHas('error');

        // First check-in succeeds
        $this->actingAs($barista)->post(route('attendance.checkin.store'), [
            'photo' => $fakePng,
            'latitude' => $outlet->latitude,
            'longitude' => $outlet->longitude,
        ])->assertSessionHas('success');

        // Second check-in same day must be rejected
        $this->actingAs($barista)->post(route('attendance.checkin.store'), [
            'photo' => $fakePng,
            'latitude' => $outlet->latitude,
            'longitude' => $outlet->longitude,
        ])->assertSessionHas('error');
    }

    public function test_self_shift_swap_is_rejected(): void
    {
        $barista = User::where('email', 'barista@kopikita.id')->firstOrFail();
        $sched = Schedule::where('employee_id', $barista->employee->id)->firstOrFail();

        $this->actingAs($barista)->post(route('schedules.swap.store'), [
            'requester_schedule_id' => $sched->id,
            'target_id' => $barista->employee->id,
            'reason' => 'Coba tukar dengan diri sendiri',
        ])->assertSessionHasErrors('target_id');
    }

    public function test_sick_leave_without_attachment_is_rejected(): void
    {
        $barista = User::where('email', 'barista@kopikita.id')->firstOrFail();
        $sakit = LeaveType::where('code', 'SAKIT')->firstOrFail();

        $this->actingAs($barista)->post(route('leaves.store'), [
            'leave_type_id' => $sakit->id,
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'reason' => 'Demam tinggi',
        ])->assertSessionHas('error');
    }

    public function test_finalized_payroll_cannot_be_regenerated_or_refinalized(): void
    {
        $owner = User::where('email', 'owner@kopikita.id')->firstOrFail();
        $period = PayrollPeriod::create([
            'name' => 'Gaji Uji Lock',
            'start_date' => Carbon::today('Asia/Jakarta')->startOfMonth(),
            'end_date' => Carbon::today('Asia/Jakarta')->endOfMonth(),
            'status' => 'draft',
        ]);

        // Finalize empty period must fail
        $this->actingAs($owner)->post(route('payroll.finalize', $period))
            ->assertSessionHas('error');

        // Generate & finalize
        $this->actingAs($owner)->post(route('payroll.generate', $period))
            ->assertSessionHas('success');
        $this->actingAs($owner)->post(route('payroll.finalize', $period))
            ->assertSessionHas('success');

        // Regenerating locked period must fail
        $this->actingAs($owner)->post(route('payroll.generate', $period))
            ->assertSessionHas('error');
    }

    public function test_insufficient_stock_and_po_over_receipt_are_rejected(): void
    {
        $manager = User::where('email', 'manager@kopikita.id')->firstOrFail();
        $item = Item::firstOrFail();

        // Out qty > current_stock must fail cleanly
        $this->actingAs($manager)->post(route('inventory.items.movement', $item), [
            'type' => 'out',
            'qty' => $item->current_stock + 500,
            'note' => 'Uji stok minus',
        ])->assertSessionHas('error');

        // PO over-receipt must fail cleanly
        $po = PurchaseOrder::with('items')->firstOrFail();
        $poItem = $po->items->first();
        $this->actingAs($manager)->post(route('purchase-orders.receive', $po), [
            'received' => [$poItem->id => $poItem->qty_ordered + 50],
        ])->assertSessionHas('error');
    }

    public function test_invoice_overpayment_and_paying_paid_invoice_are_rejected(): void
    {
        $finance = User::where('email', 'keuangan@kopikita.id')->firstOrFail();
        $invoice = Invoice::where('status', 'unpaid')->firstOrFail();

        // Overpayment rejected
        $this->actingAs($finance)->post(route('invoices.pay', $invoice), [
            'amount' => $invoice->total_amount + 100000,
            'paid_at' => now()->toDateString(),
            'method' => 'transfer',
        ])->assertSessionHas('error');

        // Exact full payment succeeds
        $this->actingAs($finance)->post(route('invoices.pay', $invoice), [
            'amount' => $invoice->total_amount,
            'paid_at' => now()->toDateString(),
            'method' => 'transfer',
        ])->assertSessionHas('success');

        $this->assertSame('paid', $invoice->fresh()->status);

        // Paying again rejected
        $this->actingAs($finance)->post(route('invoices.pay', $invoice), [
            'amount' => 1000,
            'paid_at' => now()->toDateString(),
            'method' => 'transfer',
        ])->assertSessionHas('error');
    }

    public function test_kpi_template_rejects_total_weight_not_equal_to_100(): void
    {
        $owner = User::where('email', 'owner@kopikita.id')->firstOrFail();
        $pos = Position::firstOrFail();
        $ind = KpiIndicator::firstOrFail();

        $this->actingAs($owner)->post(route('kpi.templates.save'), [
            'position_id' => $pos->id,
            'weights' => [$ind->id => 70],
        ])->assertSessionHas('error');
    }

    public function test_excel_exports_return_valid_xlsx_downloads(): void
    {
        $owner = User::where('email', 'owner@kopikita.id')->firstOrFail();
        $period = PayrollPeriod::create([
            'name' => 'Gaji Export Test',
            'start_date' => Carbon::today('Asia/Jakarta')->startOfMonth(),
            'end_date' => Carbon::today('Asia/Jakarta')->endOfMonth(),
            'status' => 'draft',
        ]);
        app(PayrollCalculator::class)->generateForPeriod($period);

        $payrollExport = $this->actingAs($owner)->get(route('reports.payroll.export', $period));
        $payrollExport->assertStatus(200);
        $this->assertStringContainsString('.xlsx', (string) $payrollExport->headers->get('content-disposition'));

        $invExport = $this->actingAs($owner)->get(route('reports.inventory.export'));
        $invExport->assertStatus(200);
        $this->assertStringContainsString('.xlsx', (string) $invExport->headers->get('content-disposition'));
    }

    public function test_cash_advance_cannot_be_approved_by_non_owner(): void
    {
        $manager = User::where('email', 'manager@kopikita.id')->firstOrFail();
        $barista = Employee::whereHas('user', fn ($q) => $q->where('email', 'barista@kopikita.id'))->firstOrFail();

        $ca = CashAdvance::create([
            'employee_id' => $barista->id,
            'amount' => 300000,
            'installments' => 1,
            'reason' => 'Keperluan mendadak',
            'status' => 'pending',
        ]);

        $this->actingAs($manager)->post(route('cash-advances.decide', $ca), [
            'decision' => 'approved',
        ])->assertStatus(403);
    }
}

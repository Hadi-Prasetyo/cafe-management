<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\PayrollPeriod;
use App\Models\Schedule;
use App\Models\User;
use App\Services\PayrollCalculator;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CafeWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_owner_can_access_all_main_modules(): void
    {
        $owner = User::where('email', 'owner@kopikita.id')->firstOrFail();

        $routes = [
            '/dashboard',
            '/master/outlet',
            '/master/jabatan',
            '/master/karyawan',
            '/shift',
            '/jadwal',
            '/absensi',
            '/perizinan',
            '/kas-bon',
            '/payroll',
            '/template-gaji',
            '/inventori/barang',
            '/inventori/opname',
            '/supplier',
            '/purchase-order',
            '/invoice',
            '/kpi',
            '/kpi/template',
            '/laporan/audit',
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($owner)->get($url);
            $response->assertStatus(200, "Route {$url} gagal diakses Owner.");
        }
    }

    public function test_employee_cannot_access_owner_only_routes_or_other_payslips(): void
    {
        $barista = User::where('email', 'barista@kopikita.id')->firstOrFail();
        $kasir = User::where('email', 'kasir@kopikita.id')->firstOrFail();

        $this->actingAs($barista)->get('/template-gaji')->assertStatus(403);
        $this->actingAs($barista)->get('/master/outlet')->assertStatus(403);
        $this->actingAs($barista)->get('/absen')->assertStatus(200);
        $this->actingAs($barista)->get('/payroll')->assertStatus(200);

        // Generate payroll and verify barista cannot download kasir's PDF payslip
        $period = PayrollPeriod::create([
            'name' => 'Gaji Uji RBAC',
            'start_date' => Carbon::today('Asia/Jakarta')->startOfMonth(),
            'end_date' => Carbon::today('Asia/Jakarta')->endOfMonth(),
            'status' => 'draft',
        ]);
        app(PayrollCalculator::class)->generateForPeriod($period);

        $kasirSlip = $period->payslips()->where('employee_id', $kasir->employee->id)->firstOrFail();
        $baristaSlip = $period->payslips()->where('employee_id', $barista->employee->id)->firstOrFail();

        $this->actingAs($barista)->get(route('payroll.payslip.pdf', $kasirSlip))->assertStatus(403);
        $this->actingAs($barista)->get(route('payroll.payslip.pdf', $baristaSlip))->assertStatus(200);
    }

    public function test_manager_approving_leave_updates_schedule(): void
    {
        $manager = User::where('email', 'manager@kopikita.id')->firstOrFail();
        $leave = LeaveRequest::where('status', 'pending')->firstOrFail();

        $response = $this->actingAs($manager)->post(route('leaves.decide', $leave), [
            'decision' => 'approved',
        ]);

        $response->assertRedirect();
        $this->assertSame('approved', $leave->fresh()->status);
        $this->assertTrue(
            Schedule::where('employee_id', $leave->employee_id)
                ->whereDate('date', $leave->start_date->toDateString())
                ->where('status', 'leave')
                ->exists()
        );
    }
}

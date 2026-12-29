<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\CashAdvance;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\KpiEvaluation;
use App\Models\LeaveRequest;
use App\Models\PayrollPeriod;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $today = Carbon::today('Asia/Jakarta');
        $monthStr = $today->format('Y-m');

        $employee = $user->employee;

        // Summary metrics
        $totalEmployees = Employee::where('status', 'aktif')->count();
        $todayPresent = Attendance::whereDate('date', $today)->whereIn('status', ['hadir', 'telat'])->count();
        $todayLate = Attendance::whereDate('date', $today)->where('status', 'telat')->count();
        $pendingLeaves = LeaveRequest::where('status', 'pending')->count();
        $pendingCashAdvances = CashAdvance::where('status', 'pending')->count();

        $lowStockItems = Item::with(['unit', 'outlet'])
            ->where('is_active', true)
            ->whereColumn('current_stock', '<=', 'min_stock')
            ->orderBy('current_stock')
            ->limit(6)
            ->get();

        $unpaidInvoices = Invoice::with('supplier')
            ->whereIn('status', ['unpaid', 'partial'])
            ->orderBy('due_date')
            ->limit(6)
            ->get();

        $totalUnpaidAmount = (float) Invoice::whereIn('status', ['unpaid', 'partial'])
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as sisa')
            ->value('sisa');

        // 7-day attendance chart data
        $chartLabels = [];
        $chartHadir = [];
        $chartTelat = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $today->copy()->subDays($i);
            $chartLabels[] = $d->translatedFormat('d M');
            $chartHadir[] = Attendance::whereDate('date', $d)->where('status', 'hadir')->count();
            $chartTelat[] = Attendance::whereDate('date', $d)->where('status', 'telat')->count();
        }

        // Employee personal summary
        $myTodaySchedule = $employee
            ? Schedule::with('shift')->where('employee_id', $employee->id)->whereDate('date', $today)->first()
            : null;
        $myTodayAttendance = $employee
            ? Attendance::where('employee_id', $employee->id)->whereDate('date', $today)->first()
            : null;
        $myLatestKpi = $employee
            ? KpiEvaluation::where('employee_id', $employee->id)->orderByDesc('period_month')->first()
            : null;

        $latestPeriod = PayrollPeriod::withCount('payslips')->latest()->first();

        return view('dashboard', compact(
            'user',
            'employee',
            'today',
            'monthStr',
            'totalEmployees',
            'todayPresent',
            'todayLate',
            'pendingLeaves',
            'pendingCashAdvances',
            'lowStockItems',
            'unpaidInvoices',
            'totalUnpaidAmount',
            'chartLabels',
            'chartHadir',
            'chartTelat',
            'myTodaySchedule',
            'myTodayAttendance',
            'myLatestKpi',
            'latestPeriod',
        ));
    }
}

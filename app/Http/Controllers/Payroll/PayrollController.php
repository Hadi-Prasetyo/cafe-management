<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\PayrollPeriod;
use App\Models\Payslip;
use App\Services\PayrollCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class PayrollController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $canManage = $user->hasAnyRole(['owner', 'finance']);

        if ($canManage) {
            $periods = PayrollPeriod::with('outlet')
                ->withCount('payslips')
                ->withSum('payslips', 'net_salary')
                ->latest()
                ->get();
            $outlets = Outlet::where('is_active', true)->orderBy('name')->get();

            return view('payroll.periods.index', compact('periods', 'outlets'));
        }

        // Employee view: only own payslips
        $payslips = Payslip::with(['period', 'items'])
            ->where('employee_id', $user->employee?->id ?? 0)
            ->latest()
            ->get();

        return view('payroll.my_payslips', compact('payslips'));
    }

    public function storePeriod(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'outlet_id' => ['nullable', 'exists:outlets,id'],
            'name' => ['required', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $period = PayrollPeriod::create($data + ['status' => 'draft']);

        return redirect()->route('payroll.show', $period)->with('success', 'Periode payroll berhasil dibuat.');
    }

    public function show(PayrollPeriod $period): View
    {
        $period->load(['outlet', 'finalizer', 'payslips.employee.user', 'payslips.employee.position', 'payslips.items']);

        return view('payroll.periods.show', compact('period'));
    }

    public function generate(PayrollPeriod $period, PayrollCalculator $calculator): RedirectResponse
    {
        try {
            $generated = $calculator->generateForPeriod($period);

            return back()->with('success', "Berhasil menghitung {$generated->count()} slip gaji draft.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function finalize(PayrollPeriod $period, PayrollCalculator $calculator): RedirectResponse
    {
        try {
            $calculator->finalizePeriod($period, Auth::user());

            return back()->with('success', 'Periode payroll difinalisasi, dikunci, dan cicilan kas bon dicatat lunas.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function downloadPdf(Payslip $payslip): Response
    {
        $user = Auth::user();
        $canView = $user->hasAnyRole(['owner', 'finance'])
            || ($user->employee && $user->employee->id === $payslip->employee_id);
        abort_unless($canView, 403);

        $payslip->load(['period', 'employee.user', 'employee.position', 'employee.outlet', 'items']);

        $pdf = Pdf::loadView('payroll.pdf.payslip', compact('payslip'))
            ->setPaper('a4', 'portrait');

        $filename = sprintf('SlipGaji_%s_%s.pdf', $payslip->employee->nik, $payslip->period->end_date->format('Ym'));

        return $pdf->download($filename);
    }
}

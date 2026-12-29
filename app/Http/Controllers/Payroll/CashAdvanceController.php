<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\CashAdvance;
use App\Services\CashAdvanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class CashAdvanceController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $canManage = $user->hasAnyRole(['owner', 'finance', 'manager']);
        $canApprove = $user->hasRole('owner');

        $advances = CashAdvance::with(['employee.user', 'employee.position', 'approver', 'installmentItems'])
            ->when(! $canManage && $user->employee, fn ($q) => $q->where('employee_id', $user->employee->id))
            ->latest()
            ->paginate(20);

        return view('payroll.cash_advances.index', compact('advances', 'canApprove'));
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = Auth::user()->employee;
        if (! $employee) {
            return back()->with('error', 'Akun Anda tidak terhubung dengan data karyawan.');
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:50000', 'max:50000000'],
            'installments' => ['required', 'integer', 'min:1', 'max:24'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        CashAdvance::create([
            'employee_id' => $employee->id,
            'amount' => $data['amount'],
            'installments' => $data['installments'],
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'Pengajuan kas bon berhasil dikirim dan menunggu persetujuan Owner.');
    }

    public function decide(Request $request, CashAdvance $cashAdvance, CashAdvanceService $service): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'rejection_note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            if ($data['decision'] === 'approved') {
                $service->approve($cashAdvance, Auth::user());

                return back()->with('success', 'Kas bon disetujui dan jadwal cicilan telah dibuat.');
            }
            $service->reject($cashAdvance, Auth::user(), $data['rejection_note'] ?? null);

            return back()->with('success', 'Pengajuan kas bon ditolak.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}

<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\CashAdvanceInstallment;
use App\Models\Employee;
use App\Models\KpiEvaluation;
use App\Models\LeaveRequest;
use App\Models\PayrollPeriod;
use App\Models\Payslip;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PayrollCalculator
{
    public function generateForPeriod(PayrollPeriod $period): Collection
    {
        if ($period->status !== 'draft') {
            throw new RuntimeException('Periode payroll yang sudah difinalisasi tidak dapat dihitung ulang.');
        }

        $query = Employee::with(['position.salaryTemplate.items.component', 'salaryOverrides', 'user'])
            ->where('status', 'aktif');

        if ($period->outlet_id) {
            $query->where('outlet_id', $period->outlet_id);
        }

        $employees = $query->get();

        return DB::transaction(function () use ($period, $employees) {
            $results = collect();
            foreach ($employees as $employee) {
                $results->push($this->calculateForEmployee($period, $employee));
            }

            return $results;
        });
    }

    public function calculateForEmployee(PayrollPeriod $period, Employee $employee): Payslip
    {
        $template = $employee->position?->salaryTemplate;
        $overrides = $employee->salaryOverrides->keyBy('salary_component_id');
        $baseOverride = $employee->salaryOverrides->firstWhere('salary_component_id', null);

        $baseSalary = (float) ($baseOverride?->custom_base_salary ?? $template?->base_salary ?? 0);

        // Attendance summary in period
        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('date', [$period->start_date->toDateString(), $period->end_date->toDateString()])
            ->get();

        $daysPresent = $attendances->whereIn('status', ['hadir', 'telat'])->count();
        $daysAbsent = $attendances->where('status', 'alpa')->count();
        $lateMinutes = (int) $attendances->sum('late_minutes');
        $overtimeMinutes = (int) $attendances->sum('overtime_minutes');

        // Unpaid approved leave days overlapping period
        $unpaidLeaveDays = (int) LeaveRequest::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereHas('leaveType', fn ($q) => $q->where('is_paid', false))
            ->whereDate('start_date', '<=', $period->end_date->toDateString())
            ->whereDate('end_date', '>=', $period->start_date->toDateString())
            ->sum('total_days');

        $lines = [];
        $totalEarnings = $baseSalary;
        $totalDeductions = 0.0;

        if ($template) {
            foreach ($template->items as $item) {
                $component = $item->component;
                if (! $component || ! $component->is_active) {
                    continue;
                }

                $override = $overrides->get($component->id);
                $rate = (float) ($override?->amount ?? $item->amount);

                $qty = match ($component->calc_method) {
                    'fixed' => 1.0,
                    'per_attendance' => (float) $daysPresent,
                    'per_late_minute' => (float) $lateMinutes,
                    'per_overtime_hour' => round($overtimeMinutes / 60, 2),
                    'per_absent_day' => (float) ($daysAbsent + $unpaidLeaveDays),
                    'percentage_of_base' => round($baseSalary / 100, 4),
                    default => 1.0,
                };

                $amount = round($qty * $rate, 2);
                if ($amount <= 0) {
                    continue;
                }

                $lines[] = [
                    'name' => $component->name,
                    'type' => $component->type,
                    'quantity' => $qty,
                    'rate' => $rate,
                    'amount' => $amount,
                ];

                if ($component->type === 'earning') {
                    $totalEarnings += $amount;
                } else {
                    $totalDeductions += $amount;
                }
            }
        }

        // KPI bonus for the period month
        $periodMonth = $period->end_date->format('Y-m');
        $kpiEval = KpiEvaluation::where('employee_id', $employee->id)
            ->where('period_month', $periodMonth)
            ->where('status', 'finalized')
            ->first();

        $kpiBonus = (float) ($kpiEval?->bonus_amount ?? 0);
        if ($kpiBonus > 0) {
            $lines[] = [
                'name' => "Bonus KPI ({$periodMonth} - Grade {$kpiEval->grade})",
                'type' => 'earning',
                'quantity' => 1,
                'rate' => $kpiBonus,
                'amount' => $kpiBonus,
            ];
            $totalEarnings += $kpiBonus;
        }

        // Due unpaid cash advance installments
        $dueInstallments = CashAdvanceInstallment::whereHas('cashAdvance', function ($q) use ($employee) {
            $q->where('employee_id', $employee->id)->where('status', 'approved');
        })
            ->whereNull('paid_at')
            ->where(function ($q) use ($period) {
                $q->whereNull('due_date')
                    ->orWhereDate('due_date', '<=', $period->end_date->toDateString());
            })
            ->orderBy('installment_number')
            ->get();

        // Take at most one pending installment per active cash advance per period
        $selectedInstallments = $dueInstallments->unique('cash_advance_id');
        $cashAdvanceDeduction = (float) $selectedInstallments->sum('amount');

        if ($cashAdvanceDeduction > 0) {
            foreach ($selectedInstallments as $inst) {
                $lines[] = [
                    'name' => "Cicilan Kas Bon #{$inst->cash_advance_id} (Ke-{$inst->installment_number})",
                    'type' => 'deduction',
                    'quantity' => 1,
                    'rate' => $inst->amount,
                    'amount' => $inst->amount,
                ];
            }
            $totalDeductions += $cashAdvanceDeduction;
        }

        $netSalary = max(0, round($totalEarnings - $totalDeductions, 2));

        $snapshot = [
            'employee_name' => $employee->user?->name,
            'nik' => $employee->nik,
            'position' => $employee->position?->name,
            'outlet' => $employee->outlet?->name,
            'bank_name' => $employee->bank_name,
            'bank_account' => $employee->bank_account,
            'attendance_summary' => [
                'days_present' => $daysPresent,
                'days_absent' => $daysAbsent,
                'unpaid_leave_days' => $unpaidLeaveDays,
                'late_minutes' => $lateMinutes,
                'overtime_minutes' => $overtimeMinutes,
            ],
            'installment_ids' => $selectedInstallments->pluck('id')->all(),
            'lines' => $lines,
        ];

        $payslip = Payslip::updateOrCreate(
            [
                'payroll_period_id' => $period->id,
                'employee_id' => $employee->id,
            ],
            [
                'base_salary' => $baseSalary,
                'total_earnings' => round($totalEarnings, 2),
                'total_deductions' => round($totalDeductions, 2),
                'cash_advance_deduction' => round($cashAdvanceDeduction, 2),
                'kpi_bonus' => round($kpiBonus, 2),
                'net_salary' => $netSalary,
                'snapshot_json' => $snapshot,
            ]
        );

        $payslip->items()->delete();
        foreach ($lines as $line) {
            $payslip->items()->create($line);
        }

        return $payslip->load('items', 'employee.user', 'employee.position');
    }

    public function finalizePeriod(PayrollPeriod $period, User $user): void
    {
        if ($period->status !== 'draft') {
            throw new RuntimeException('Periode payroll sudah difinalisasi.');
        }

        if ($period->payslips()->count() === 0) {
            throw new RuntimeException('Belum ada slip gaji yang di-generate untuk periode ini.');
        }

        DB::transaction(function () use ($period, $user) {
            $payslips = $period->payslips()->get();

            foreach ($payslips as $payslip) {
                $installmentIds = $payslip->snapshot_json['installment_ids'] ?? [];
                if (! empty($installmentIds)) {
                    $installments = CashAdvanceInstallment::with('cashAdvance')
                        ->whereIn('id', $installmentIds)
                        ->whereNull('paid_at')
                        ->get();

                    foreach ($installments as $inst) {
                        $inst->update([
                            'payslip_id' => $payslip->id,
                            'paid_at' => now(),
                        ]);

                        $advance = $inst->cashAdvance;
                        if ($advance && $advance->installmentItems()->whereNull('paid_at')->count() === 0) {
                            $advance->update(['status' => 'paid_off']);
                        }
                    }
                }
            }

            $period->update([
                'status' => 'finalized',
                'finalized_by' => $user->id,
                'finalized_at' => now(),
            ]);
        });
    }
}

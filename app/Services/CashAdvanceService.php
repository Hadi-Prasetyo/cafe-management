<?php

namespace App\Services;

use App\Models\CashAdvance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CashAdvanceService
{
    public function approve(CashAdvance $advance, User $approver): CashAdvance
    {
        if ($advance->status !== 'pending') {
            throw new RuntimeException('Pengajuan kas bon ini sudah diproses.');
        }

        return DB::transaction(function () use ($advance, $approver) {
            $advance->update([
                'status' => 'approved',
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'disbursed_at' => now(),
            ]);

            $installments = max(1, (int) $advance->installments);
            $perInstallment = floor($advance->amount / $installments);
            $remainder = $advance->amount - ($perInstallment * $installments);

            $startDue = Carbon::now()->endOfMonth();

            for ($i = 1; $i <= $installments; $i++) {
                $amount = $perInstallment + ($i === $installments ? $remainder : 0);
                $advance->installmentItems()->create([
                    'installment_number' => $i,
                    'amount' => $amount,
                    'due_date' => $startDue->copy()->addMonths($i - 1)->endOfMonth()->toDateString(),
                ]);
            }

            return $advance->fresh('installmentItems');
        });
    }

    public function reject(CashAdvance $advance, User $approver, ?string $note = null): CashAdvance
    {
        if ($advance->status !== 'pending') {
            throw new RuntimeException('Pengajuan kas bon ini sudah diproses.');
        }

        $advance->update([
            'status' => 'rejected',
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'rejection_note' => $note,
        ]);

        return $advance->fresh();
    }
}

<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\KpiEvaluation;
use App\Models\KpiGradeRule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KpiService
{
    public function calculateAttendanceScore(Employee $employee, string $periodMonth): float
    {
        $start = Carbon::createFromFormat('Y-m', $periodMonth)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get();

        if ($attendances->isEmpty()) {
            return 100.0;
        }

        $absentCount = $attendances->where('status', 'alpa')->count();
        $lateCount = $attendances->where('status', 'telat')->count();
        $totalLateMinutes = (int) $attendances->sum('late_minutes');

        // Deduction: 15 pts per alpa, 3 pts per late day, 0.2 pt per late minute (capped)
        $penalty = ($absentCount * 15) + ($lateCount * 3) + min(20, $totalLateMinutes * 0.2);

        return max(0.0, round(100.0 - $penalty, 2));
    }

    public function evaluate(
        Employee $employee,
        string $periodMonth,
        array $manualScores,
        User $evaluator,
        ?string $feedback = null,
        ?string $improvementTarget = null,
        bool $finalize = false,
    ): KpiEvaluation {
        $template = $employee->position?->kpiTemplate?->load('items.indicator');
        if (! $template || $template->items->isEmpty()) {
            throw new RuntimeException('Template KPI untuk jabatan karyawan ini belum diatur.');
        }

        $totalWeight = (int) $template->items->sum('weight');
        if ($totalWeight !== 100) {
            throw new RuntimeException("Total bobot template KPI harus 100% (saat ini {$totalWeight}%).");
        }

        return DB::transaction(function () use (
            $employee,
            $periodMonth,
            $manualScores,
            $evaluator,
            $feedback,
            $improvementTarget,
            $finalize,
            $template,
        ) {
            $autoScore = $this->calculateAttendanceScore($employee, $periodMonth);
            $weightedTotal = 0.0;
            $scoreRows = [];

            foreach ($template->items as $item) {
                $indicator = $item->indicator;
                $score = $indicator->source === 'auto_attendance'
                    ? $autoScore
                    : (float) ($manualScores[$indicator->id]['score'] ?? $manualScores[$indicator->id] ?? 0);

                $score = max(0.0, min(100.0, $score));
                $note = is_array($manualScores[$indicator->id] ?? null)
                    ? ($manualScores[$indicator->id]['note'] ?? null)
                    : null;

                $weightedTotal += ($score * ($item->weight / 100));
                $scoreRows[] = [
                    'kpi_indicator_id' => $indicator->id,
                    'score' => round($score, 2),
                    'weight' => $item->weight,
                    'note' => $note,
                ];
            }

            $totalScore = round($weightedTotal, 2);

            $gradeRule = KpiGradeRule::where('min_score', '<=', $totalScore)
                ->where('max_score', '>=', $totalScore)
                ->orderByDesc('min_score')
                ->first();

            $evaluation = KpiEvaluation::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'period_month' => $periodMonth,
                ],
                [
                    'evaluator_id' => $evaluator->id,
                    'total_score' => $totalScore,
                    'grade' => $gradeRule?->grade ?? 'C',
                    'bonus_amount' => (float) ($gradeRule?->bonus_amount ?? 0),
                    'feedback' => $feedback,
                    'improvement_target' => $improvementTarget,
                    'status' => $finalize ? 'finalized' : 'draft',
                ]
            );

            $evaluation->scores()->delete();
            foreach ($scoreRows as $row) {
                $evaluation->scores()->create($row);
            }

            return $evaluation->fresh('scores.indicator', 'employee.user', 'employee.position');
        });
    }
}

<?php

namespace App\Http\Controllers\Kpi;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\KpiEvaluation;
use App\Models\KpiGradeRule;
use App\Models\KpiIndicator;
use App\Models\KpiTemplate;
use App\Models\Position;
use App\Services\KpiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class KpiController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $canEvaluate = $user->hasAnyRole(['owner', 'manager']);
        $periodMonth = $request->month ?? now('Asia/Jakarta')->format('Y-m');

        $evaluations = KpiEvaluation::with(['employee.user', 'employee.position', 'evaluator', 'scores.indicator'])
            ->when(! $canEvaluate && $user->employee, fn ($q) => $q->where('employee_id', $user->employee->id))
            ->when($request->month, fn ($q, $m) => $q->where('period_month', $m))
            ->orderByDesc('period_month')
            ->orderByDesc('total_score')
            ->get();

        $employees = $canEvaluate
            ? Employee::with(['user', 'position.kpiTemplate.items.indicator'])->where('status', 'aktif')->orderBy('nik')->get()
            : collect();

        $indicators = KpiIndicator::where('is_active', true)->get();

        return view('kpi.index', compact('evaluations', 'employees', 'indicators', 'periodMonth', 'canEvaluate'));
    }

    public function storeEvaluation(Request $request, KpiService $kpiService): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'period_month' => ['required', 'date_format:Y-m'],
            'scores' => ['required', 'array'],
            'scores.*.score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'scores.*.note' => ['nullable', 'string', 'max:255'],
            'feedback' => ['nullable', 'string', 'max:1000'],
            'improvement_target' => ['nullable', 'string', 'max:1000'],
            'finalize' => ['nullable', 'boolean'],
        ]);

        $employee = Employee::with('position.kpiTemplate.items.indicator')->findOrFail($data['employee_id']);

        try {
            $kpiService->evaluate(
                employee: $employee,
                periodMonth: $data['period_month'],
                manualScores: $data['scores'],
                evaluator: Auth::user(),
                feedback: $data['feedback'] ?? null,
                improvementTarget: $data['improvement_target'] ?? null,
                finalize: $request->boolean('finalize', true),
            );

            return back()->with('success', "Penilaian KPI {$employee->user->name} bulan {$data['period_month']} berhasil disimpan.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function templates(): View
    {
        $indicators = KpiIndicator::orderBy('source')->orderBy('name')->get();
        $positions = Position::with('kpiTemplate.items.indicator')->orderBy('name')->get();
        $gradeRules = KpiGradeRule::orderByDesc('min_score')->get();

        return view('kpi.templates', compact('indicators', 'positions', 'gradeRules'));
    }

    public function saveTemplate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'position_id' => ['required', 'exists:positions,id'],
            'weights' => ['required', 'array'],
            'weights.*' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $total = array_sum(array_map('intval', $data['weights']));
        if ($total !== 100) {
            return back()->with('error', "Total bobot KPI harus tepat 100% (saat ini {$total}%).");
        }

        $position = Position::findOrFail($data['position_id']);

        DB::transaction(function () use ($position, $data) {
            $tpl = KpiTemplate::updateOrCreate(
                ['position_id' => $position->id],
                ['name' => "Template KPI {$position->name}"]
            );
            $tpl->items()->delete();
            foreach ($data['weights'] as $indicatorId => $weight) {
                if ((int) $weight > 0) {
                    $tpl->items()->create([
                        'kpi_indicator_id' => (int) $indicatorId,
                        'weight' => (int) $weight,
                    ]);
                }
            }
        });

        return back()->with('success', "Template KPI {$position->name} berhasil disimpan.");
    }

    public function updateGradeRule(Request $request, KpiGradeRule $rule): RedirectResponse
    {
        $data = $request->validate([
            'min_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'bonus_amount' => ['required', 'numeric', 'min:0'],
            'label' => ['nullable', 'string', 'max:100'],
        ]);

        $rule->update($data);

        return back()->with('success', "Aturan Grade {$rule->grade} berhasil diperbarui.");
    }
}

<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Position;
use App\Models\SalaryComponent;
use App\Models\SalaryTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SalaryTemplateController extends Controller
{
    public function index(): View
    {
        $components = SalaryComponent::orderBy('type')->orderBy('name')->get();
        $positions = Position::with('salaryTemplate.items.component')->orderBy('name')->get();

        return view('payroll.templates.index', compact('components', 'positions'));
    }

    public function storeComponent(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:40', 'unique:salary_components,code'],
            'type' => ['required', 'in:earning,deduction'],
            'calc_method' => ['required', 'in:fixed,per_attendance,per_late_minute,per_overtime_hour,per_absent_day,percentage_of_base'],
            'default_amount' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        SalaryComponent::create($data);

        return back()->with('success', 'Komponen gaji berhasil ditambahkan.');
    }

    public function destroyComponent(SalaryComponent $component): RedirectResponse
    {
        $component->delete();

        return back()->with('success', 'Komponen gaji berhasil dihapus.');
    }

    public function saveTemplate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'position_id' => ['required', 'exists:positions,id'],
            'name' => ['required', 'string', 'max:150'],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'components' => ['nullable', 'array'],
            'components.*.enabled' => ['nullable'],
            'components.*.amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($data) {
            $template = SalaryTemplate::updateOrCreate(
                ['position_id' => $data['position_id']],
                [
                    'name' => $data['name'],
                    'base_salary' => $data['base_salary'],
                ]
            );

            $template->items()->delete();
            foreach ($data['components'] ?? [] as $compId => $cfg) {
                if (! empty($cfg['enabled'])) {
                    $template->items()->create([
                        'salary_component_id' => (int) $compId,
                        'amount' => (float) ($cfg['amount'] ?? 0),
                    ]);
                }
            }
        });

        return back()->with('success', 'Template gaji jabatan berhasil disimpan.');
    }
}

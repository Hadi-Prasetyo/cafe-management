@extends('layouts.app')
@section('title', 'Template Bobot & Grade KPI')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-stone-200 p-5">
        <h2 class="font-semibold text-stone-900 mb-3">Aturan Grade & Bonus KPI</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach($gradeRules as $rule)
            <form method="POST" action="{{ route('kpi.grade-rules.update', $rule) }}" class="rounded-xl border border-stone-200 p-3.5 space-y-2 text-xs">
                @csrf @method('PUT')
                <div class="flex items-center justify-between">
                    <span class="text-base font-bold text-stone-900">Grade {{ $rule->grade }}</span>
                    <input name="label" value="{{ $rule->label }}" class="w-28 rounded border border-stone-200 px-2 py-0.5 text-right">
                </div>
                <div class="grid grid-cols-2 gap-1.5">
                    <div>
                        <label class="text-stone-500">Min</label>
                        <input type="number" step="0.01" name="min_score" value="{{ $rule->min_score }}" class="w-full rounded border border-stone-300 px-2 py-1">
                    </div>
                    <div>
                        <label class="text-stone-500">Max</label>
                        <input type="number" step="0.01" name="max_score" value="{{ $rule->max_score }}" class="w-full rounded border border-stone-300 px-2 py-1">
                    </div>
                </div>
                <div>
                    <label class="text-stone-500">Bonus Payroll (Rp)</label>
                    <input type="number" name="bonus_amount" value="{{ $rule->bonus_amount }}" class="w-full rounded border border-stone-300 px-2 py-1 font-semibold">
                </div>
                <button class="w-full py-1.5 rounded-lg bg-stone-900 text-white font-medium">Simpan</button>
            </form>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-4">
        <div>
            <h2 class="font-semibold text-stone-900">Bobot Indikator KPI per Jabatan</h2>
            <p class="text-xs text-stone-500">Total bobot tiap jabatan harus tepat 100%.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($positions as $pos)
            @php $existing = $pos->kpiTemplate ? $pos->kpiTemplate->items->pluck('weight', 'kpi_indicator_id') : collect(); @endphp
            <form method="POST" action="{{ route('kpi.templates.save') }}" class="rounded-xl border border-stone-200 p-4 space-y-2.5 text-xs">
                @csrf
                <input type="hidden" name="position_id" value="{{ $pos->id }}">
                <h3 class="text-sm font-semibold text-stone-900">{{ $pos->name }}</h3>
                @foreach($indicators as $ind)
                <div class="flex items-center justify-between gap-2">
                    <span>{{ $ind->name }} <span class="text-stone-400">({{ $ind->source === 'auto_attendance' ? 'Otomatis' : 'Manual' }})</span></span>
                    <div class="flex items-center gap-1">
                        <input type="number" name="weights[{{ $ind->id }}]" min="0" max="100" value="{{ $existing[$ind->id] ?? 0 }}"
                               class="w-16 rounded border border-stone-300 px-2 py-1 text-right">
                        <span>%</span>
                    </div>
                </div>
                @endforeach
                <button class="w-full py-2 rounded-xl bg-amber-700 hover:bg-amber-800 text-white font-medium">Simpan Bobot {{ $pos->name }}</button>
            </form>
            @endforeach
        </div>
    </div>
</div>
@endsection

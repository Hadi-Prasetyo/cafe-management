@extends('layouts.app')
@section('title', 'Penilaian KPI Bulanan')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    @if($canEvaluate)
    <div class="bg-white rounded-2xl border border-stone-200 p-5 h-fit">
        <h2 class="font-semibold text-stone-900 mb-3">Input Penilaian KPI</h2>
        <p class="text-xs text-stone-500 mb-4">Indikator <strong>Kedisiplinan</strong> dihitung otomatis dari data absensi bulan terkait.</p>
        <form method="POST" action="{{ route('kpi.evaluate.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Karyawan</label>
                <select name="employee_id" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->user->name }} ({{ $emp->position->name }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Periode Bulan</label>
                <input type="month" name="period_month" value="{{ $periodMonth }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>

            <div class="space-y-2.5 pt-2 border-t border-stone-100">
                <p class="text-xs font-semibold text-stone-700">Nilai Indikator Manual (0 – 100)</p>
                @foreach($indicators->where('source', 'manual') as $ind)
                <div>
                    <label class="block text-xs text-stone-600 mb-1">{{ $ind->name }}</label>
                    <div class="grid grid-cols-3 gap-2">
                        <input type="number" name="scores[{{ $ind->id }}][score]" min="0" max="100" value="85" required
                               class="rounded-xl border border-stone-300 px-2.5 py-1.5 text-sm">
                        <input type="text" name="scores[{{ $ind->id }}][note]" placeholder="Catatan singkat"
                               class="col-span-2 rounded-xl border border-stone-300 px-2.5 py-1.5 text-xs">
                    </div>
                </div>
                @endforeach
            </div>

            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Feedback & Apresiasi</label>
                <textarea name="feedback" rows="2" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Target Perbaikan Bulan Depan</label>
                <textarea name="improvement_target" rows="2" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm"></textarea>
            </div>
            <label class="flex items-center gap-2 text-xs text-stone-700">
                <input type="checkbox" name="finalize" value="1" checked class="rounded border-stone-300 text-amber-700">
                <span>Finalisasi (bonus otomatis masuk ke Payroll)</span>
            </label>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">Simpan Penilaian KPI</button>
        </form>
    </div>
    @endif

    <div class="{{ $canEvaluate ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-2xl border border-stone-200 p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-stone-900">Rapor KPI Karyawan</h2>
            <form method="GET" class="flex items-center gap-2">
                <input type="month" name="month" value="{{ request('month') }}" class="rounded-lg border border-stone-300 px-2.5 py-1 text-xs">
                <button class="px-3 py-1 rounded-lg bg-stone-900 text-white text-xs">Filter</button>
            </form>
        </div>

        @forelse($evaluations as $ev)
        <div class="rounded-xl border border-stone-200 p-4 space-y-3">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <p class="font-bold text-stone-900">{{ $ev->employee->user->name }}</p>
                    <p class="text-xs text-stone-500">{{ $ev->employee->position->name }} · Periode {{ $ev->period_month }} · Penilai: {{ $ev->evaluator->name }}</p>
                </div>
                <div class="text-right">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-sm font-bold {{ $ev->grade === 'A' ? 'bg-emerald-100 text-emerald-800' : ($ev->grade === 'B' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800') }}">
                        Skor {{ $ev->total_score }} · Grade {{ $ev->grade }}
                    </span>
                    @if($ev->bonus_amount > 0)
                        <p class="text-xs text-emerald-700 font-medium mt-1">Bonus: Rp {{ number_format($ev->bonus_amount, 0, ',', '.') }}</p>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                @foreach($ev->scores as $sc)
                <div class="rounded-lg bg-stone-50 px-3 py-2 flex items-center justify-between">
                    <span>{{ $sc->indicator->name }} ({{ $sc->weight }}%)</span>
                    <strong>{{ $sc->score }}</strong>
                </div>
                @endforeach
            </div>

            @if($ev->feedback || $ev->improvement_target)
            <div class="text-xs text-stone-600 space-y-1 pt-1 border-t border-stone-100">
                @if($ev->feedback)<p><strong>Feedback:</strong> {{ $ev->feedback }}</p>@endif
                @if($ev->improvement_target)<p><strong>Target Perbaikan:</strong> {{ $ev->improvement_target }}</p>@endif
            </div>
            @endif
        </div>
        @empty
        <p class="text-sm text-stone-500 text-center py-8">Belum ada penilaian KPI.</p>
        @endforelse
    </div>
</div>
@endsection

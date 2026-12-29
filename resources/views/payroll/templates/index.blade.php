@extends('layouts.app')
@section('title', 'Template & Komponen Gaji (Owner)')

@section('content')
<div class="space-y-6">
    {{-- Section 1: Komponen Gaji --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl border border-stone-200 p-5 h-fit">
            <h2 class="font-semibold text-stone-900 mb-3">Tambah Komponen Gaji</h2>
            <p class="text-xs text-stone-500 mb-4">Buat komponen pendapatan atau potongan sesuai kebijakan cafe (termasuk BPJS/tunjangan/potongan).</p>
            <form method="POST" action="{{ route('salary-templates.components.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Nama Komponen</label>
                    <input name="name" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" placeholder="Tunjangan Jabatan / BPJS">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Kode Unik</label>
                    <input name="code" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" placeholder="TUNJ_JAB">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-medium text-stone-600 mb-1">Tipe</label>
                        <select name="type" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                            <option value="earning">Pendapatan (+)</option>
                            <option value="deduction">Potongan (−)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-stone-600 mb-1">Nominal / % Default</label>
                        <input name="default_amount" type="number" step="0.01" min="0" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Metode Hitung</label>
                    <select name="calc_method" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                        <option value="fixed">Nominal Tetap per Periode</option>
                        <option value="per_attendance">Per Hari Hadir</option>
                        <option value="per_late_minute">Per Menit Terlambat</option>
                        <option value="per_overtime_hour">Per Jam Lembur</option>
                        <option value="per_absent_day">Per Hari Alpa / Izin Tak Dibayar</option>
                        <option value="percentage_of_base">Persentase dari Gaji Pokok (%)</option>
                    </select>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">Simpan Komponen</button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-200 p-5">
            <h2 class="font-semibold text-stone-900 mb-4">Daftar Komponen Gaji ({{ $components->count() }})</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-stone-500 uppercase border-b border-stone-200">
                        <tr>
                            <th class="py-2 pr-3">Komponen</th>
                            <th class="py-2 pr-3">Tipe</th>
                            <th class="py-2 pr-3">Metode Hitung</th>
                            <th class="py-2 pr-3 text-right">Default</th>
                            <th class="py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($components as $comp)
                        <tr>
                            <td class="py-2.5 pr-3">
                                <p class="font-medium text-stone-900">{{ $comp->name }}</p>
                                <p class="text-xs font-mono text-stone-400">{{ $comp->code }}</p>
                            </td>
                            <td class="py-2.5 pr-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $comp->type === 'earning' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $comp->type === 'earning' ? 'Pendapatan' : 'Potongan' }}
                                </span>
                            </td>
                            <td class="py-2.5 pr-3 text-xs text-stone-600">{{ $comp->calcMethodLabel() }}</td>
                            <td class="py-2.5 pr-3 text-right font-medium">
                                {{ $comp->calc_method === 'percentage_of_base' ? $comp->default_amount.'%' : 'Rp '.number_format($comp->default_amount, 0, ',', '.') }}
                            </td>
                            <td class="py-2.5">
                                <form method="POST" action="{{ route('salary-templates.components.destroy', $comp) }}" onsubmit="return confirm('Hapus komponen ini?')">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-rose-600 hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Section 2: Template Gaji per Jabatan --}}
    <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-5">
        <div>
            <h2 class="font-semibold text-stone-900">Template Gaji per Jabatan</h2>
            <p class="text-xs text-stone-500">Atur gaji pokok dan komponen yang aktif untuk masing-masing jabatan.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($positions as $pos)
            @php
                $tpl = $pos->salaryTemplate;
                $existingItems = $tpl ? $tpl->items->keyBy('salary_component_id') : collect();
            @endphp
            <form method="POST" action="{{ route('salary-templates.save') }}" class="rounded-xl border border-stone-200 p-4 space-y-3">
                @csrf
                <input type="hidden" name="position_id" value="{{ $pos->id }}">
                <input type="hidden" name="name" value="Template Gaji {{ $pos->name }}">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-semibold text-stone-900">{{ $pos->name }}</h3>
                    <span class="text-xs font-mono text-stone-400">{{ $pos->code }}</span>
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Gaji Pokok (Rp)</label>
                    <input type="number" name="base_salary" value="{{ $tpl?->base_salary ?? 0 }}" min="0" required
                           class="w-full rounded-xl border border-stone-300 px-3 py-1.5 text-sm font-semibold">
                </div>
                <div class="space-y-1.5 max-h-52 overflow-y-auto pr-1">
                    @foreach($components as $comp)
                    @php $item = $existingItems->get($comp->id); @endphp
                    <div class="flex items-center justify-between gap-2 text-xs py-1 border-b border-stone-100 last:border-0">
                        <label class="flex items-center gap-2 flex-1">
                            <input type="checkbox" name="components[{{ $comp->id }}][enabled]" value="1" @checked($item !== null)
                                   class="rounded border-stone-300 text-amber-700">
                            <span>{{ $comp->name }}</span>
                        </label>
                        <input type="number" step="0.01" name="components[{{ $comp->id }}][amount]"
                               value="{{ $item?->amount ?? $comp->default_amount }}"
                               class="w-28 rounded-lg border border-stone-300 px-2 py-1 text-right">
                    </div>
                    @endforeach
                </div>
                <button type="submit" class="w-full py-2 rounded-xl bg-stone-900 hover:bg-stone-800 text-white text-xs font-medium">
                    Simpan Template {{ $pos->name }}
                </button>
            </form>
            @endforeach
        </div>
    </div>
</div>
@endsection

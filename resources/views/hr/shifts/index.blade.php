@extends('layouts.app')
@section('title', 'Master Shift')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-2xl border border-stone-200 p-5 h-fit">
        <h2 class="font-semibold text-stone-900 mb-4">Tambah Shift Baru</h2>
        <form method="POST" action="{{ route('shifts.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Outlet</label>
                <select name="outlet_id" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}">{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Nama Shift</label>
                <input name="name" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" placeholder="Shift Malam">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Jam Masuk</label>
                    <input name="start_time" type="time" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Jam Pulang</label>
                    <input name="end_time" type="time" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Toleransi Telat (menit)</label>
                    <input name="late_tolerance_minutes" type="number" value="10" min="0" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Warna Label</label>
                    <input name="color" type="color" value="#d97706" class="w-full h-9 rounded-xl border border-stone-300 px-1 py-1">
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">Simpan Shift</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-200 p-5">
        <h2 class="font-semibold text-stone-900 mb-4">Daftar Shift ({{ $shifts->count() }})</h2>
        <div class="space-y-2.5">
            @foreach($shifts as $shift)
            <div class="flex items-center justify-between gap-3 rounded-xl border border-stone-200 p-3.5">
                <div class="flex items-center gap-3">
                    <span class="w-3 h-8 rounded-full" style="background-color: {{ $shift->color }}"></span>
                    <div>
                        <p class="font-semibold text-stone-900">{{ $shift->name }}</p>
                        <p class="text-xs text-stone-500">
                            {{ $shift->outlet->name }} · {{ substr($shift->start_time, 0, 5) }} – {{ substr($shift->end_time, 0, 5) }}
                            · Toleransi {{ $shift->late_tolerance_minutes }} mnt
                        </p>
                    </div>
                </div>
                <form method="POST" action="{{ route('shifts.destroy', $shift) }}" onsubmit="return confirm('Hapus shift ini?')">
                    @csrf @method('DELETE')
                    <button class="text-xs text-rose-600 hover:underline">Hapus</button>
                </form>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

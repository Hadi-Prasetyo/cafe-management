@extends('layouts.app')
@section('title', 'Rekap & Verifikasi Absensi')

@section('content')
<div class="space-y-4">
    <form method="GET" class="bg-white rounded-2xl border border-stone-200 p-4 flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1">Dari Tanggal</label>
            <input type="date" name="from" value="{{ $dateFrom }}" class="rounded-xl border border-stone-300 px-3 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-stone-600 mb-1">Sampai Tanggal</label>
            <input type="date" name="to" value="{{ $dateTo }}" class="rounded-xl border border-stone-300 px-3 py-1.5 text-sm">
        </div>
        <label class="flex items-center gap-2 text-xs text-stone-700 pb-2">
            <input type="checkbox" name="flagged" value="1" @checked(request('flagged') === '1') class="rounded border-stone-300 text-amber-700">
            <span>Hanya yang ditandai (flag)</span>
        </label>
        <button class="px-4 py-2 rounded-xl bg-amber-700 text-white text-sm font-medium">Filter</button>
    </form>

    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-stone-500 uppercase bg-stone-50 border-b border-stone-200">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Karyawan</th>
                        <th class="px-4 py-3">Masuk / Pulang</th>
                        <th class="px-4 py-3">Jarak GPS & Foto</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($attendances as $att)
                    <tr class="{{ $att->is_flagged ? 'bg-rose-50/50' : '' }}">
                        <td class="px-4 py-3 whitespace-nowrap">{{ $att->date->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-stone-900">{{ $att->employee->user->name }}</p>
                            <p class="text-xs text-stone-500">{{ $att->employee->position->name }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div>Masuk: <strong>{{ $att->check_in_at?->format('H:i') ?? '-' }}</strong>
                                @if($att->late_minutes > 0)<span class="text-amber-700">(+{{ $att->late_minutes }}m)</span>@endif
                            </div>
                            <div>Pulang: <strong>{{ $att->check_out_at?->format('H:i') ?? '-' }}</strong>
                                @if($att->overtime_minutes > 0)<span class="text-emerald-700">(OT {{ $att->overtime_minutes }}m)</span>@endif
                            </div>
                        </td>
                        <td class="px-4 py-3 text-xs space-y-1">
                            @if($att->check_in_distance_m !== null)
                                <div>Jarak: {{ $att->check_in_distance_m }} m</div>
                            @endif
                            <div class="flex gap-2">
                                @if($att->check_in_photo)
                                    <a href="{{ route('attendance.photo', [$att, 'in']) }}" target="_blank" class="text-amber-700 underline">Foto Masuk</a>
                                @endif
                                @if($att->check_out_photo)
                                    <a href="{{ route('attendance.photo', [$att, 'out']) }}" target="_blank" class="text-sky-700 underline">Foto Pulang</a>
                                @endif
                            </div>
                            @if($att->flag_reason)
                                <div class="text-rose-600 font-medium">{{ $att->flag_reason }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $att->status === 'hadir' ? 'bg-emerald-100 text-emerald-700' : ($att->status === 'telat' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                                {{ ucfirst($att->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if($att->is_flagged)
                            <form method="POST" action="{{ route('attendance.verify', $att) }}">
                                @csrf
                                <button class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-xs">Verifikasi</button>
                            </form>
                            @elseif($att->verified_at)
                                <span class="text-xs text-emerald-700">Terverifikasi</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-stone-500">Belum ada data absensi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-stone-100">{{ $attendances->links() }}</div>
    </div>
</div>
@endsection

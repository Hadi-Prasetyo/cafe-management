@extends('layouts.app')
@section('title', 'Jadwal Shift Mingguan')

@section('content')
<div class="space-y-6">
    {{-- Week navigation & Copy button --}}
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white rounded-2xl border border-stone-200 p-4">
        <div class="flex items-center gap-2">
            <a href="{{ route('schedules.index', ['week' => $weekStart->copy()->subWeek()->toDateString()]) }}"
               class="px-3 py-1.5 rounded-lg border border-stone-300 text-xs hover:bg-stone-50">← Minggu Lalu</a>
            <span class="text-sm font-semibold text-stone-900 px-2">
                {{ $days->first()->translatedFormat('d M') }} – {{ $days->last()->translatedFormat('d M Y') }}
            </span>
            <a href="{{ route('schedules.index', ['week' => $weekStart->copy()->addWeek()->toDateString()]) }}"
               class="px-3 py-1.5 rounded-lg border border-stone-300 text-xs hover:bg-stone-50">Minggu Depan →</a>
        </div>

        @if($canManage)
        <form method="POST" action="{{ route('schedules.copy-week') }}">
            @csrf
            <input type="hidden" name="week_start" value="{{ $weekStart->toDateString() }}">
            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-xs font-medium">
                Salin dari Minggu Sebelumnya
            </button>
        </form>
        @endif
    </div>

    {{-- Weekly Grid --}}
    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-stone-50 border-b border-stone-200 text-stone-600">
                    <tr>
                        <th class="px-4 py-3 min-w-[160px]">Karyawan</th>
                        @foreach($days as $day)
                        <th class="px-2 py-3 text-center min-w-[115px] {{ $day->isToday() ? 'bg-amber-50 text-amber-800 font-bold' : '' }}">
                            <div>{{ $day->translatedFormat('D') }}</div>
                            <div class="text-[11px] font-normal">{{ $day->format('d/m') }}</div>
                        </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($employees as $emp)
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-stone-900">{{ $emp->user->name }}</p>
                            <p class="text-[11px] text-stone-500">{{ $emp->position->name }}</p>
                        </td>
                        @foreach($days as $day)
                        @php $cell = $schedules->get($emp->id.'_'.$day->toDateString())?->first(); @endphp
                        <td class="px-2 py-2 text-center align-top {{ $day->isToday() ? 'bg-amber-50/40' : '' }}">
                            @if($canManage)
                            <form method="POST" action="{{ route('schedules.upsert') }}">
                                @csrf
                                <input type="hidden" name="employee_id" value="{{ $emp->id }}">
                                <input type="hidden" name="date" value="{{ $day->toDateString() }}">
                                <input type="hidden" name="status" value="scheduled">
                                <select name="shift_id" onchange="if(this.value==='OFF'){this.form.status.value='off';this.value='';} this.form.submit();"
                                        class="w-full rounded-lg border border-stone-200 px-1.5 py-1 text-[11px] {{ $cell?->status === 'leave' ? 'bg-sky-50 border-sky-300 text-sky-800' : ($cell?->shift ? 'bg-amber-50 border-amber-300 text-stone-800 font-medium' : 'text-stone-400') }}">
                                    <option value="">- Libur -</option>
                                    @if($cell?->status === 'leave')
                                        <option value="" selected>Izin/Cuti</option>
                                    @endif
                                    @foreach($shifts as $s)
                                        <option value="{{ $s->id }}" @selected($cell?->shift_id === $s->id)>
                                            {{ $s->name }} ({{ substr($s->start_time, 0, 5) }})
                                        </option>
                                    @endforeach
                                    <option value="OFF">Tandai Libur</option>
                                </select>
                            </form>
                            @else
                                @if($cell?->status === 'leave')
                                    <span class="inline-block px-2 py-1 rounded-lg bg-sky-100 text-sky-800 font-medium">Izin/Cuti</span>
                                @elseif($cell?->shift)
                                    <span class="inline-block px-2 py-1 rounded-lg text-white font-medium" style="background-color: {{ $cell->shift->color }}">
                                        {{ $cell->shift->name }}<br>{{ substr($cell->shift->start_time, 0, 5) }}–{{ substr($cell->shift->end_time, 0, 5) }}
                                    </span>
                                @else
                                    <span class="text-stone-400">Libur</span>
                                @endif
                            @endif
                        </td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Shift Swap Section --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @if(auth()->user()->employee)
        <div class="bg-white rounded-2xl border border-stone-200 p-5 h-fit">
            <h3 class="font-semibold text-stone-900 mb-3">Ajukan Tukar Shift</h3>
            @php
                $myUpcoming = \App\Models\Schedule::with('shift')
                    ->where('employee_id', auth()->user()->employee->id)
                    ->whereDate('date', '>=', now('Asia/Jakarta')->toDateString())
                    ->where('status', 'scheduled')
                    ->orderBy('date')
                    ->limit(14)
                    ->get();
            @endphp
            <form method="POST" action="{{ route('schedules.swap.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Jadwal Saya yang Ditukar</label>
                    <select name="requester_schedule_id" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                        @foreach($myUpcoming as $ms)
                            <option value="{{ $ms->id }}">{{ $ms->date->format('d/m/Y') }} — {{ $ms->shift?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Tukar Dengan Rekan</label>
                    <select name="target_id" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                        @foreach($allActiveEmployees as $ae)
                            @if($ae->id !== auth()->user()->employee->id)
                                <option value="{{ $ae->id }}">{{ $ae->user->name }} ({{ $ae->position->name }})</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Alasan</label>
                    <textarea name="reason" rows="2" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm"></textarea>
                </div>
                <button type="submit" class="w-full py-2 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">Kirim Pengajuan</button>
            </form>
        </div>
        @endif

        <div class="{{ auth()->user()->employee ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-2xl border border-stone-200 p-5">
            <h3 class="font-semibold text-stone-900 mb-3">Riwayat & Permintaan Tukar Shift</h3>
            <div class="space-y-2.5">
                @forelse($swapRequests as $sr)
                <div class="rounded-xl border border-stone-200 p-3.5 flex flex-wrap items-center justify-between gap-3 text-sm">
                    <div>
                        <p class="font-medium text-stone-900">
                            {{ $sr->requester->user->name }} ⇄ {{ $sr->target->user->name }}
                        </p>
                        <p class="text-xs text-stone-500">
                            Tanggal {{ $sr->requesterSchedule->date->format('d/m/Y') }} ({{ $sr->requesterSchedule->shift?->name }}) · Alasan: {{ $sr->reason }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($sr->status === 'pending' && $canManage)
                            <form method="POST" action="{{ route('schedules.swap.decide', $sr) }}">
                                @csrf
                                <input type="hidden" name="decision" value="approved">
                                <button class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs">Setujui</button>
                            </form>
                            <form method="POST" action="{{ route('schedules.swap.decide', $sr) }}">
                                @csrf
                                <input type="hidden" name="decision" value="rejected">
                                <button class="px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs">Tolak</button>
                            </form>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $sr->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($sr->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                                {{ ucfirst($sr->status) }}
                            </span>
                        @endif
                    </div>
                </div>
                @empty
                <p class="text-sm text-stone-500 text-center py-6">Belum ada permintaan tukar shift.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

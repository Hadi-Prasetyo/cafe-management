@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
{{-- Employee Quick Card --}}
@if($employee)
<div class="bg-white rounded-2xl border border-stone-200 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <p class="text-xs font-medium text-amber-700 uppercase tracking-wide">Halo, {{ $user->name }}</p>
        <h2 class="text-lg font-semibold text-stone-900 mt-0.5">
            {{ $employee->position->name }} · {{ $employee->outlet->name }}
        </h2>
        <p class="text-sm text-stone-600 mt-1">
            @if($myTodaySchedule && $myTodaySchedule->shift)
                Jadwal hari ini: <span class="font-medium text-stone-900">{{ $myTodaySchedule->shift->name }}</span>
                ({{ substr($myTodaySchedule->shift->start_time, 0, 5) }}–{{ substr($myTodaySchedule->shift->end_time, 0, 5) }})
            @else
                Tidak ada jadwal shift hari ini.
            @endif
            @if($myTodayAttendance?->check_in_at)
                · Masuk <span class="font-medium text-emerald-700">{{ $myTodayAttendance->check_in_at->format('H:i') }}</span>
                @if($myTodayAttendance->check_out_at)
                    · Pulang <span class="font-medium text-sky-700">{{ $myTodayAttendance->check_out_at->format('H:i') }}</span>
                @endif
            @endif
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('attendance.checkin') }}" class="px-4 py-2 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium transition">
            {{ $myTodayAttendance?->check_in_at && !$myTodayAttendance->check_out_at ? 'Absen Pulang' : 'Absen Foto & GPS' }}
        </a>
        <a href="{{ route('leaves.index') }}" class="px-4 py-2 rounded-xl border border-stone-300 hover:bg-stone-50 text-stone-700 text-sm font-medium transition">
            Ajukan Izin
        </a>
    </div>
</div>
@endif

@hasanyrole('owner|manager|finance')
{{-- KPI Stat Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-stone-200 p-5">
        <p class="text-xs font-medium text-stone-500">Karyawan Aktif</p>
        <p class="text-2xl font-bold text-stone-900 mt-1">{{ $totalEmployees }}</p>
        <p class="text-xs text-stone-500 mt-1">Hadir hari ini: <span class="font-semibold text-emerald-700">{{ $todayPresent }}</span> ({{ $todayLate }} telat)</p>
    </div>
    <div class="bg-white rounded-2xl border border-stone-200 p-5">
        <p class="text-xs font-medium text-stone-500">Menunggu Persetujuan</p>
        <p class="text-2xl font-bold text-amber-700 mt-1">{{ $pendingLeaves + $pendingCashAdvances }}</p>
        <p class="text-xs text-stone-500 mt-1">{{ $pendingLeaves }} izin/cuti · {{ $pendingCashAdvances }} kas bon</p>
    </div>
    <div class="bg-white rounded-2xl border border-stone-200 p-5">
        <p class="text-xs font-medium text-stone-500">Stok Di Bawah Minimum</p>
        <p class="text-2xl font-bold {{ $lowStockItems->count() > 0 ? 'text-rose-600' : 'text-emerald-700' }} mt-1">{{ $lowStockItems->count() }}</p>
        <p class="text-xs text-stone-500 mt-1">Perlu segera dibuatkan PO</p>
    </div>
    <div class="bg-white rounded-2xl border border-stone-200 p-5">
        <p class="text-xs font-medium text-stone-500">Tagihan Supplier Belum Lunas</p>
        <p class="text-2xl font-bold text-stone-900 mt-1">Rp {{ number_format($totalUnpaidAmount, 0, ',', '.') }}</p>
        <p class="text-xs text-stone-500 mt-1">{{ $unpaidInvoices->count() }} invoice aktif</p>
    </div>
</div>

{{-- Chart & Alerts Grid --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-200 p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold text-stone-900">Tren Kehadiran 7 Hari Terakhir</h3>
            <span class="text-xs text-stone-500">Tepat waktu vs Terlambat</span>
        </div>
        <div class="h-64">
            <canvas id="attendanceChart"></canvas>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 p-5 flex flex-col">
        <div class="flex items-center justify-between mb-3">
            <h3 class="font-semibold text-stone-900">Peringatan Stok Minim</h3>
            <a href="{{ route('inventory.items.index') }}" class="text-xs text-amber-700 hover:underline">Lihat semua</a>
        </div>
        @forelse($lowStockItems as $item)
            <div class="py-2.5 border-b border-stone-100 last:border-0 flex items-center justify-between gap-2 text-sm">
                <div>
                    <p class="font-medium text-stone-800">{{ $item->name }}</p>
                    <p class="text-xs text-stone-500">Min: {{ $item->min_stock }} {{ $item->unit->symbol }}</p>
                </div>
                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">
                    {{ $item->current_stock }} {{ $item->unit->symbol }}
                </span>
            </div>
        @empty
            <p class="text-sm text-stone-500 my-auto text-center py-6">Semua stok berada di atas batas minimum.</p>
        @endforelse
    </div>
</div>

{{-- Unpaid Invoices --}}
<div class="bg-white rounded-2xl border border-stone-200 p-5">
    <div class="flex items-center justify-between mb-3">
        <h3 class="font-semibold text-stone-900">Invoice Supplier Jatuh Tempo / Belum Lunas</h3>
        <a href="{{ route('invoices.index') }}" class="text-xs text-amber-700 hover:underline">Kelola invoice</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs text-stone-500 uppercase border-b border-stone-200">
                <tr>
                    <th class="py-2 pr-4">No. Invoice</th>
                    <th class="py-2 pr-4">Supplier</th>
                    <th class="py-2 pr-4">Jatuh Tempo</th>
                    <th class="py-2 pr-4 text-right">Sisa Tagihan</th>
                    <th class="py-2">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($unpaidInvoices as $inv)
                <tr>
                    <td class="py-2.5 pr-4 font-medium text-stone-900">{{ $inv->invoice_number }}</td>
                    <td class="py-2.5 pr-4">{{ $inv->supplier->name }}</td>
                    <td class="py-2.5 pr-4 {{ $inv->due_date->isPast() ? 'text-rose-600 font-semibold' : '' }}">
                        {{ $inv->due_date->format('d/m/Y') }}
                    </td>
                    <td class="py-2.5 pr-4 text-right font-medium">Rp {{ number_format($inv->remainingAmount(), 0, ',', '.') }}</td>
                    <td class="py-2.5">
                        <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $inv->status === 'partial' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700' }}">
                            {{ $inv->status === 'partial' ? 'Sebagian' : 'Belum Lunas' }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="py-6 text-center text-stone-500">Tidak ada invoice belum lunas.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@else
{{-- Employee Personal Dashboard --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <a href="{{ route('schedules.index') }}" class="bg-white rounded-2xl border border-stone-200 p-5 hover:border-amber-400 transition">
        <p class="text-xs font-medium text-stone-500">Jadwal Shift</p>
        <p class="text-base font-semibold text-stone-900 mt-1">Lihat Jadwal & Tukar Shift</p>
    </a>
    <a href="{{ route('payroll.index') }}" class="bg-white rounded-2xl border border-stone-200 p-5 hover:border-amber-400 transition">
        <p class="text-xs font-medium text-stone-500">Keuangan</p>
        <p class="text-base font-semibold text-stone-900 mt-1">Slip Gaji & Kas Bon Saya</p>
    </a>
    <a href="{{ route('kpi.index') }}" class="bg-white rounded-2xl border border-stone-200 p-5 hover:border-amber-400 transition">
        <p class="text-xs font-medium text-stone-500">KPI Terbaru</p>
        <p class="text-base font-semibold text-stone-900 mt-1">
            @if($myLatestKpi)
                Skor {{ $myLatestKpi->total_score }} (Grade {{ $myLatestKpi->grade }})
            @else
                Belum ada penilaian
            @endif
        </p>
    </a>
</div>
@endhasanyrole
@endsection

@push('scripts')
@hasanyrole('owner|manager|finance')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('attendanceChart');
    if (!ctx || typeof window.Chart === 'undefined') return;
    new window.Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($chartLabels),
            datasets: [
                { label: 'Hadir Tepat Waktu', data: @json($chartHadir), backgroundColor: '#059669', borderRadius: 6 },
                { label: 'Terlambat', data: @json($chartTelat), backgroundColor: '#d97706', borderRadius: 6 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });
});
</script>
@endhasanyrole
@endpush

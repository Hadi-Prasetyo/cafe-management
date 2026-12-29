@extends('layouts.app')
@section('title', 'Detail Payroll — '.$period->name)

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-stone-200 p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs text-stone-500">Periode {{ $period->start_date->format('d/m/Y') }} – {{ $period->end_date->format('d/m/Y') }}</p>
            <h2 class="text-lg font-bold text-stone-900">{{ $period->name }}</h2>
            <p class="text-xs text-stone-500 mt-0.5">
                Status: <strong>{{ $period->status === 'finalized' ? 'Final (Terkunci)' : 'Draft' }}</strong>
                · Total Gaji Bersih: <strong>Rp {{ number_format($period->payslips->sum('net_salary'), 0, ',', '.') }}</strong>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($period->status === 'draft')
                <form method="POST" action="{{ route('payroll.generate', $period) }}">
                    @csrf
                    <button class="px-4 py-2 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">
                        Hitung / Generate Slip Gaji
                    </button>
                </form>
                @if($period->payslips->isNotEmpty())
                <form method="POST" action="{{ route('payroll.finalize', $period) }}" onsubmit="return confirm('Finalisasi dan kunci periode ini? Cicilan kas bon akan otomatis tercatat lunas.')">
                    @csrf
                    <button class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-medium">
                        Finalisasi & Kunci
                    </button>
                </form>
                @endif
            @endif
            <a href="{{ route('reports.payroll.export', $period) }}" class="px-4 py-2 rounded-xl border border-stone-300 text-stone-700 text-sm font-medium hover:bg-stone-50">
                Export CSV/Excel
            </a>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-stone-500 uppercase bg-stone-50 border-b border-stone-200">
                    <tr>
                        <th class="px-4 py-3">Karyawan</th>
                        <th class="px-4 py-3 text-right">Gaji Pokok</th>
                        <th class="px-4 py-3 text-right">Total Pendapatan</th>
                        <th class="px-4 py-3 text-right">Total Potongan</th>
                        <th class="px-4 py-3 text-right">Kas Bon</th>
                        <th class="px-4 py-3 text-right">Gaji Bersih</th>
                        <th class="px-4 py-3">Slip PDF</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($period->payslips as $slip)
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-medium text-stone-900">{{ $slip->employee->user->name }}</p>
                            <p class="text-xs text-stone-500">{{ $slip->employee->position->name }} · Hadir {{ $slip->snapshot_json['attendance_summary']['days_present'] ?? 0 }} hr</p>
                        </td>
                        <td class="px-4 py-3 text-right">Rp {{ number_format($slip->base_salary, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right text-emerald-700">Rp {{ number_format($slip->total_earnings, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right text-rose-600">Rp {{ number_format($slip->total_deductions, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right text-amber-700">Rp {{ number_format($slip->cash_advance_deduction, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-bold text-stone-900">Rp {{ number_format($slip->net_salary, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('payroll.payslip.pdf', $slip) }}" class="text-xs font-medium text-amber-700 hover:underline">Unduh PDF</a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-stone-500">Klik "Hitung / Generate Slip Gaji" untuk memproses payroll periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

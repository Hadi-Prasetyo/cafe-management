@extends('layouts.app')
@section('title', 'Slip Gaji Saya')

@section('content')
<div class="bg-white rounded-2xl border border-stone-200 p-5">
    <h2 class="font-semibold text-stone-900 mb-4">Riwayat Slip Gaji</h2>
    <div class="space-y-3">
        @forelse($payslips as $slip)
        <div class="rounded-xl border border-stone-200 p-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="font-semibold text-stone-900">{{ $slip->period->name }}</p>
                <p class="text-xs text-stone-500">
                    Pendapatan: Rp {{ number_format($slip->total_earnings, 0, ',', '.') }}
                    · Potongan: Rp {{ number_format($slip->total_deductions, 0, ',', '.') }}
                    · Diterima: <strong class="text-stone-900">Rp {{ number_format($slip->net_salary, 0, ',', '.') }}</strong>
                </p>
            </div>
            <a href="{{ route('payroll.payslip.pdf', $slip) }}" class="px-4 py-2 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-xs font-medium">
                Unduh Slip PDF
            </a>
        </div>
        @empty
        <p class="text-sm text-stone-500 text-center py-8">Belum ada slip gaji tersedia.</p>
        @endforelse
    </div>
</div>
@endsection

@extends('layouts.app')
@section('title', 'Kas Bon Karyawan')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    @if(auth()->user()->employee)
    <div class="bg-white rounded-2xl border border-stone-200 p-5 h-fit">
        <h2 class="font-semibold text-stone-900 mb-4">Ajukan Kas Bon</h2>
        <form method="POST" action="{{ route('cash-advances.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Nominal (Rp)</label>
                <input type="number" name="amount" min="50000" step="50000" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" placeholder="500000">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Jumlah Cicilan (Periode Gaji)</label>
                <input type="number" name="installments" min="1" max="12" value="2" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Keperluan</label>
                <textarea name="reason" rows="3" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm"></textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">
                Ajukan Kas Bon
            </button>
        </form>
    </div>
    @endif

    <div class="{{ auth()->user()->employee ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-2xl border border-stone-200 p-5">
        <h2 class="font-semibold text-stone-900 mb-4">Daftar Kas Bon & Cicilan</h2>
        <div class="space-y-3">
            @forelse($advances as $ca)
            <div class="rounded-xl border border-stone-200 p-4 flex flex-wrap items-start justify-between gap-3">
                <div class="space-y-1 text-sm">
                    <p class="font-semibold text-stone-900">
                        {{ $ca->employee->user->name }} · Rp {{ number_format($ca->amount, 0, ',', '.') }}
                    </p>
                    <p class="text-xs text-stone-600">
                        Tenor: {{ $ca->installments }}x cicilan · Sisa: <strong>Rp {{ number_format($ca->remainingAmount(), 0, ',', '.') }}</strong>
                    </p>
                    <p class="text-xs text-stone-500">Alasan: {{ $ca->reason }}</p>
                </div>
                <div class="flex items-center gap-2">
                    @if($ca->status === 'pending' && $canApprove)
                        <form method="POST" action="{{ route('cash-advances.decide', $ca) }}">
                            @csrf
                            <input type="hidden" name="decision" value="approved">
                            <button class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-medium">Setujui</button>
                        </form>
                        <form method="POST" action="{{ route('cash-advances.decide', $ca) }}">
                            @csrf
                            <input type="hidden" name="decision" value="rejected">
                            <button class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-medium">Tolak</button>
                        </form>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $ca->status === 'paid_off' ? 'bg-sky-100 text-sky-700' : ($ca->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($ca->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800')) }}">
                            {{ $ca->status === 'paid_off' ? 'Lunas' : ($ca->status === 'approved' ? 'Berjalan' : ($ca->status === 'rejected' ? 'Ditolak' : 'Menunggu')) }}
                        </span>
                    @endif
                </div>
            </div>
            @empty
            <p class="text-sm text-stone-500 text-center py-8">Belum ada pengajuan kas bon.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $advances->links() }}</div>
    </div>
</div>
@endsection

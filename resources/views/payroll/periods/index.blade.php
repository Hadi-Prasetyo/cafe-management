@extends('layouts.app')
@section('title', 'Periode Payroll & Slip Gaji')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-2xl border border-stone-200 p-5 h-fit">
        <h2 class="font-semibold text-stone-900 mb-4">Buat Periode Payroll Baru</h2>
        <form method="POST" action="{{ route('payroll.periods.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Nama Periode</label>
                <input name="name" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm"
                       value="Gaji {{ now('Asia/Jakarta')->translatedFormat('F Y') }}">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Outlet (kosongkan = semua outlet)</label>
                <select name="outlet_id" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                    <option value="">Semua Outlet</option>
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}">{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Tanggal Mulai</label>
                    <input type="date" name="start_date" value="{{ now('Asia/Jakarta')->startOfMonth()->toDateString() }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Tanggal Akhir</label>
                    <input type="date" name="end_date" value="{{ now('Asia/Jakarta')->endOfMonth()->toDateString() }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">
                Buat Periode
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-200 p-5">
        <h2 class="font-semibold text-stone-900 mb-4">Daftar Periode Payroll</h2>
        <div class="space-y-3">
            @forelse($periods as $p)
            <a href="{{ route('payroll.show', $p) }}" class="block rounded-xl border border-stone-200 hover:border-amber-400 p-4 transition">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="font-semibold text-stone-900">{{ $p->name }}</p>
                        <p class="text-xs text-stone-500">
                            {{ $p->start_date->format('d/m/Y') }} – {{ $p->end_date->format('d/m/Y') }}
                            · {{ $p->payslips_count }} slip · Total: <strong>Rp {{ number_format($p->payslips_sum_net_salary ?? 0, 0, ',', '.') }}</strong>
                        </p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $p->status === 'finalized' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                        {{ $p->status === 'finalized' ? 'Final (Terkunci)' : 'Draft' }}
                    </span>
                </div>
            </a>
            @empty
            <p class="text-sm text-stone-500 text-center py-8">Belum ada periode payroll. Buat periode baru di sebelah kiri.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@extends('layouts.app')
@section('title', 'Nota & Invoice Supplier')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-2xl border border-stone-200 p-5 h-fit">
        <h2 class="font-semibold text-stone-900 mb-4">Catat Nota / Invoice Baru</h2>
        <form method="POST" action="{{ route('invoices.store') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Outlet</label>
                <select name="outlet_id" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                    @foreach($outlets as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Supplier</label>
                <select name="supplier_id" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                    @foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Terkait PO (opsional)</label>
                <select name="purchase_order_id" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                    <option value="">-- Tanpa PO --</option>
                    @foreach($orders as $po)
                        <option value="{{ $po->id }}">{{ $po->po_number }} — {{ $po->supplier->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Nomor Nota / Invoice</label>
                <input name="invoice_number" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Tgl Invoice</label>
                    <input type="date" name="invoice_date" value="{{ now('Asia/Jakarta')->toDateString() }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Jatuh Tempo</label>
                    <input type="date" name="due_date" value="{{ now('Asia/Jakarta')->addDays(14)->toDateString() }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Total Tagihan (Rp)</label>
                <input type="number" name="total_amount" min="1" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Upload Foto Nota / PDF</label>
                <input type="file" name="file" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-stone-600">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Catatan</label>
                <input name="note" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">Simpan Invoice</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-200 p-5 space-y-4">
        <h2 class="font-semibold text-stone-900">Daftar Nota & Invoice Supplier</h2>
        @forelse($invoices as $inv)
        <div class="rounded-xl border border-stone-200 p-4 space-y-3">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <p class="font-bold text-stone-900">{{ $inv->invoice_number }}</p>
                    <p class="text-xs text-stone-500">
                        {{ $inv->supplier->name }} · Tgl {{ $inv->invoice_date->format('d/m/Y') }} · Jatuh tempo
                        <strong class="{{ $inv->status !== 'paid' && $inv->due_date->isPast() ? 'text-rose-600' : '' }}">{{ $inv->due_date->format('d/m/Y') }}</strong>
                    </p>
                    @if($inv->file_path)
                        <a href="{{ route('invoices.file', $inv) }}" target="_blank" class="text-xs text-amber-700 underline">Lihat Arsip Nota</a>
                    @endif
                </div>
                <div class="text-right">
                    <p class="font-bold text-stone-900">Rp {{ number_format($inv->total_amount, 0, ',', '.') }}</p>
                    <p class="text-xs text-stone-500">Terbayar: Rp {{ number_format($inv->paid_amount, 0, ',', '.') }}</p>
                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-xs font-medium {{ $inv->status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($inv->status === 'partial' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                        {{ $inv->status === 'paid' ? 'Lunas' : ($inv->status === 'partial' ? 'Sebagian' : 'Belum Lunas') }}
                    </span>
                </div>
            </div>

            @if($inv->status !== 'paid')
            <form method="POST" action="{{ route('invoices.pay', $inv) }}" enctype="multipart/form-data" class="bg-stone-50 rounded-xl p-3 flex flex-wrap items-center gap-2">
                @csrf
                <input type="number" name="amount" value="{{ $inv->remainingAmount() }}" min="1" max="{{ $inv->remainingAmount() }}" required class="w-32 rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs bg-white">
                <input type="date" name="paid_at" value="{{ now('Asia/Jakarta')->toDateString() }}" required class="rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs bg-white">
                <select name="method" class="rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs bg-white">
                    <option value="transfer">Transfer Bank</option>
                    <option value="tunai">Tunai</option>
                    <option value="qris">QRIS</option>
                </select>
                <button class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium">Catat Pembayaran</button>
            </form>
            @endif
        </div>
        @empty
        <p class="text-sm text-stone-500 text-center py-8">Belum ada invoice supplier.</p>
        @endforelse
        {{ $invoices->links() }}
    </div>
</div>
@endsection

@extends('layouts.app')
@section('title', 'Purchase Order (PO)')

@section('content')
<div class="space-y-6" x-data="{ rows: [{ item_id: '{{ $items->first()?->id }}', qty: 1, unit_price: {{ $items->first()?->avg_cost ?? 0 }} }] }">
    <div class="bg-white rounded-2xl border border-stone-200 p-5">
        <h2 class="font-semibold text-stone-900 mb-4">Buat Purchase Order Baru</h2>
        <form method="POST" action="{{ route('purchase-orders.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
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
                    <label class="block text-xs font-medium text-stone-600 mb-1">Tanggal Order</label>
                    <input type="date" name="order_date" value="{{ now('Asia/Jakarta')->toDateString() }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Estimasi Tiba</label>
                    <input type="date" name="expected_date" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label class="text-xs font-semibold text-stone-700">Daftar Barang</label>
                    <button type="button" @click="rows.push({ item_id: '{{ $items->first()?->id }}', qty: 1, unit_price: 0 })"
                            class="text-xs text-amber-700 font-medium hover:underline">+ Tambah Baris</button>
                </div>
                <template x-for="(row, idx) in rows" :key="idx">
                    <div class="grid grid-cols-12 gap-2 items-center">
                        <select :name="`items[${idx}][item_id]`" x-model="row.item_id" class="col-span-6 rounded-xl border border-stone-300 px-3 py-2 text-xs">
                            @foreach($items as $it)
                                <option value="{{ $it->id }}">{{ $it->name }} ({{ $it->unit->symbol }})</option>
                            @endforeach
                        </select>
                        <input :name="`items[${idx}][qty]`" type="number" step="0.01" min="0.01" x-model="row.qty" placeholder="Qty" class="col-span-2 rounded-xl border border-stone-300 px-2.5 py-2 text-xs">
                        <input :name="`items[${idx}][unit_price]`" type="number" min="0" x-model="row.unit_price" placeholder="Harga" class="col-span-3 rounded-xl border border-stone-300 px-2.5 py-2 text-xs">
                        <button type="button" @click="if(rows.length>1) rows.splice(idx,1)" class="col-span-1 text-rose-600 text-xs">✕</button>
                    </div>
                </template>
            </div>

            <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">Buat Purchase Order</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-4">
        <h2 class="font-semibold text-stone-900">Daftar Purchase Order</h2>
        @forelse($orders as $po)
        <div class="rounded-xl border border-stone-200 p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="font-bold text-stone-900">{{ $po->po_number }}</span>
                    <span class="text-xs text-stone-500 ml-2">{{ $po->supplier->name }} · {{ $po->order_date->format('d/m/Y') }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="font-semibold text-sm">Rp {{ number_format($po->total_amount, 0, ',', '.') }}</span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $po->status === 'received' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                        {{ ucfirst($po->status) }}
                    </span>
                </div>
            </div>

            @if(in_array($po->status, ['ordered', 'partial']))
            <form method="POST" action="{{ route('purchase-orders.receive', $po) }}" class="bg-stone-50 rounded-xl p-3 space-y-2">
                @csrf
                <p class="text-xs font-semibold text-stone-700">Terima Barang (otomatis menambah stok):</p>
                @foreach($po->items as $item)
                @php $remaining = max(0, $item->qty_ordered - $item->qty_received); @endphp
                <div class="flex items-center justify-between gap-2 text-xs">
                    <span>{{ $item->item->name }} (Dipesan {{ $item->qty_ordered }}, Diterima {{ $item->qty_received }})</span>
                    <input type="number" step="0.01" min="0" max="{{ $remaining }}" name="received[{{ $item->id }}]" value="{{ $remaining }}"
                           class="w-24 rounded-lg border border-stone-300 px-2 py-1 text-right bg-white">
                </div>
                @endforeach
                <button class="px-3.5 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-medium">
                    Konfirmasi Barang Diterima
                </button>
            </form>
            @endif
        </div>
        @empty
        <p class="text-sm text-stone-500 text-center py-6">Belum ada Purchase Order.</p>
        @endforelse
        {{ $orders->links() }}
    </div>
</div>
@endsection

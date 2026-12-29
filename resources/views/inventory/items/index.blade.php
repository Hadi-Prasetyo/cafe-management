@extends('layouts.app')
@section('title', 'Inventori & Mutasi Stok')

@section('content')
<div class="space-y-6" x-data="{ showAdd: false }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex gap-2">
            <a href="{{ route('inventory.items.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-medium {{ !request('low_stock') ? 'bg-stone-900 text-white' : 'bg-white border border-stone-300' }}">Semua Barang</a>
            <a href="{{ route('inventory.items.index', ['low_stock' => 1]) }}" class="px-3 py-1.5 rounded-lg text-xs font-medium {{ request('low_stock') ? 'bg-rose-600 text-white' : 'bg-white border border-stone-300 text-rose-700' }}">Stok Minim</a>
        </div>
        <button @click="showAdd = !showAdd" class="px-4 py-2 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">+ Tambah Barang</button>
    </div>

    <div x-show="showAdd" style="display:none;" class="bg-white rounded-2xl border border-stone-200 p-5">
        <h2 class="font-semibold text-stone-900 mb-4">Tambah Master Barang</h2>
        <form method="POST" action="{{ route('inventory.items.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Outlet</label>
                <select name="outlet_id" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                    @foreach($outlets as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">SKU</label>
                <input name="sku" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" placeholder="BHN-005">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-medium text-stone-600 mb-1">Nama Barang</label>
                <input name="name" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Kategori</label>
                <select name="category_id" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                    @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Satuan</label>
                <select name="unit_id" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                    @foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->symbol }})</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Stok Minimum</label>
                <input name="min_stock" type="number" step="0.01" value="5" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Stok Awal</label>
                <input name="initial_stock" type="number" step="0.01" value="0" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Harga Rata-rata (Rp)</label>
                <input name="avg_cost" type="number" value="0" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div class="md:col-span-3 flex items-end justify-end">
                <button type="submit" class="px-5 py-2 rounded-xl bg-amber-700 text-white text-sm font-medium">Simpan Barang</button>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-stone-500 uppercase bg-stone-50 border-b border-stone-200">
                    <tr>
                        <th class="px-4 py-3">Barang</th>
                        <th class="px-4 py-3 text-right">Stok Saat Ini</th>
                        <th class="px-4 py-3 text-right">Min</th>
                        <th class="px-4 py-3 text-right">HPP Rata-rata</th>
                        <th class="px-4 py-3">Catat Mutasi Cepat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($items as $item)
                    <tr class="{{ $item->isLowStock() ? 'bg-rose-50/40' : '' }}">
                        <td class="px-4 py-3">
                            <p class="font-medium text-stone-900">{{ $item->name }}</p>
                            <p class="text-xs text-stone-500">{{ $item->sku }} · {{ $item->category->name }}</p>
                        </td>
                        <td class="px-4 py-3 text-right font-bold {{ $item->isLowStock() ? 'text-rose-600' : 'text-stone-900' }}">
                            {{ $item->current_stock }} {{ $item->unit->symbol }}
                        </td>
                        <td class="px-4 py-3 text-right text-stone-500">{{ $item->min_stock }} {{ $item->unit->symbol }}</td>
                        <td class="px-4 py-3 text-right">Rp {{ number_format($item->avg_cost, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('inventory.items.movement', $item) }}" class="flex flex-wrap items-center gap-1.5">
                                @csrf
                                <select name="type" class="rounded-lg border border-stone-300 px-2 py-1 text-xs">
                                    <option value="out">Keluar (Pakai)</option>
                                    <option value="in">Masuk</option>
                                    <option value="waste">Waste / Rusak</option>
                                </select>
                                <input name="qty" type="number" step="0.01" min="0.01" required placeholder="Qty" class="w-20 rounded-lg border border-stone-300 px-2 py-1 text-xs">
                                <input name="note" placeholder="Catatan" class="w-28 rounded-lg border border-stone-300 px-2 py-1 text-xs">
                                <button class="px-2.5 py-1 rounded-lg bg-stone-900 text-white text-xs">Catat</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Recent Movements --}}
    <div class="bg-white rounded-2xl border border-stone-200 p-5">
        <h3 class="font-semibold text-stone-900 mb-3">Mutasi Stok Terakhir</h3>
        <div class="space-y-2 text-xs">
            @foreach($recentMovements as $mv)
            <div class="flex flex-wrap items-center justify-between gap-2 py-2 border-b border-stone-100 last:border-0">
                <div>
                    <span class="font-semibold text-stone-900">{{ $mv->item->name }}</span>
                    <span class="px-1.5 py-0.5 rounded bg-stone-100 uppercase ml-1">{{ $mv->type }}</span>
                    <span class="text-stone-500 ml-1">{{ $mv->note }}</span>
                </div>
                <div class="text-right">
                    <span class="font-bold {{ $mv->qty >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                        {{ $mv->qty >= 0 ? '+' : '' }}{{ $mv->qty }} {{ $mv->item->unit->symbol }}
                    </span>
                    <span class="text-stone-400 ml-2">({{ $mv->stock_before }} → {{ $mv->stock_after }}) · {{ $mv->created_at->format('d/m H:i') }}</span>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

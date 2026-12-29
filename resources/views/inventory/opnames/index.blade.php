@extends('layouts.app')
@section('title', 'Stock Opname')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-stone-200 p-5">
        <h2 class="font-semibold text-stone-900 mb-4">Input Stock Opname Baru</h2>
        <form method="POST" action="{{ route('inventory.opnames.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Outlet</label>
                    <select name="outlet_id" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                        @foreach($outlets as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Tanggal Opname</label>
                    <input type="date" name="opname_date" value="{{ now('Asia/Jakarta')->toDateString() }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Catatan</label>
                <input name="note" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" placeholder="Opname rutin mingguan">
            </div>

            <div class="border border-stone-200 rounded-xl overflow-hidden">
                <table class="w-full text-xs">
                    <thead class="bg-stone-50 border-b border-stone-200">
                        <tr>
                            <th class="px-3 py-2 text-left">Barang</th>
                            <th class="px-3 py-2 text-right">Stok Sistem</th>
                            <th class="px-3 py-2 text-right">Stok Fisik</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($items as $item)
                        <tr>
                            <td class="px-3 py-2 font-medium">{{ $item->name }} ({{ $item->unit->symbol }})</td>
                            <td class="px-3 py-2 text-right text-stone-500">{{ $item->current_stock }}</td>
                            <td class="px-3 py-2 text-right">
                                <input type="number" step="0.01" min="0" name="physical[{{ $item->id }}]" value="{{ $item->current_stock }}"
                                       class="w-24 rounded-lg border border-stone-300 px-2 py-1 text-right">
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">
                Simpan & Sesuaikan Stok Sistem
            </button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 p-5">
        <h2 class="font-semibold text-stone-900 mb-4">Riwayat Stock Opname</h2>
        <div class="space-y-3">
            @forelse($opnames as $op)
            <div class="rounded-xl border border-stone-200 p-4 text-sm space-y-1.5">
                <div class="flex justify-between">
                    <span class="font-semibold text-stone-900">{{ $op->code }}</span>
                    <span class="text-xs text-stone-500">{{ $op->opname_date->format('d/m/Y') }}</span>
                </div>
                <p class="text-xs text-stone-500">Oleh {{ $op->user->name }} · {{ $op->note }}</p>
                <div class="text-xs space-y-0.5 pt-1">
                    @foreach($op->items as $line)
                    <div class="flex justify-between">
                        <span>{{ $line->item->name }}</span>
                        <span class="{{ $line->difference != 0 ? 'font-semibold text-amber-700' : 'text-stone-400' }}">
                            Sistem {{ $line->system_qty }} → Fisik {{ $line->physical_qty }} ({{ $line->difference >= 0 ? '+' : '' }}{{ $line->difference }})
                        </span>
                    </div>
                    @endforeach
                </div>
            </div>
            @empty
            <p class="text-sm text-stone-500 text-center py-8">Belum ada riwayat stock opname.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

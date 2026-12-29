@extends('layouts.app')
@section('title', 'Master Supplier')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-2xl border border-stone-200 p-5 h-fit">
        <h2 class="font-semibold text-stone-900 mb-4">Tambah Supplier</h2>
        <form method="POST" action="{{ route('suppliers.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Nama Supplier</label>
                <input name="name" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Kontak Person (PIC)</label>
                <input name="contact_person" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Telepon / WA</label>
                    <input name="phone" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Termin Bayar (hari)</label>
                    <input name="payment_terms_days" type="number" value="14" min="0" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Email</label>
                <input name="email" type="email" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Alamat</label>
                <textarea name="address" rows="2" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm"></textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">Simpan Supplier</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-200 p-5">
        <h2 class="font-semibold text-stone-900 mb-4">Daftar Supplier ({{ $suppliers->count() }})</h2>
        <div class="space-y-3">
            @foreach($suppliers as $sup)
            <div class="rounded-xl border border-stone-200 p-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="font-semibold text-stone-900">{{ $sup->name }}</h3>
                    <p class="text-xs text-stone-500">PIC: {{ $sup->contact_person ?? '-' }} · {{ $sup->phone ?? '-' }} · Termin {{ $sup->payment_terms_days }} hari</p>
                    <p class="text-xs text-stone-500">{{ $sup->address }}</p>
                </div>
                <div class="text-right text-xs text-stone-500">
                    <div>{{ $sup->purchase_orders_count }} PO · {{ $sup->invoices_count }} Invoice</div>
                    <form method="POST" action="{{ route('suppliers.destroy', $sup) }}" onsubmit="return confirm('Hapus supplier ini?')" class="mt-1">
                        @csrf @method('DELETE')
                        <button class="text-rose-600 hover:underline">Hapus</button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

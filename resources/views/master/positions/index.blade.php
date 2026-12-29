@extends('layouts.app')
@section('title', 'Master Jabatan')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-2xl border border-stone-200 p-5 h-fit">
        <h2 class="font-semibold text-stone-900 mb-4">Tambah Jabatan</h2>
        <form method="POST" action="{{ route('master.positions.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Nama Jabatan</label>
                <input name="name" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" placeholder="Head Barista">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Kode</label>
                <input name="code" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" placeholder="HBAR">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Deskripsi</label>
                <textarea name="description" rows="2" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm"></textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">
                Simpan Jabatan
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-200 p-5">
        <h2 class="font-semibold text-stone-900 mb-4">Daftar Jabatan ({{ $positions->count() }})</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-stone-500 uppercase border-b border-stone-200">
                    <tr>
                        <th class="py-2 pr-4">Kode</th>
                        <th class="py-2 pr-4">Jabatan</th>
                        <th class="py-2 pr-4">Karyawan</th>
                        <th class="py-2">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($positions as $pos)
                    <tr>
                        <td class="py-2.5 pr-4 font-mono text-xs">{{ $pos->code }}</td>
                        <td class="py-2.5 pr-4">
                            <p class="font-medium text-stone-900">{{ $pos->name }}</p>
                            <p class="text-xs text-stone-500">{{ $pos->description }}</p>
                        </td>
                        <td class="py-2.5 pr-4">{{ $pos->employees_count }}</td>
                        <td class="py-2.5">
                            <form method="POST" action="{{ route('master.positions.destroy', $pos) }}" onsubmit="return confirm('Hapus jabatan ini?')">
                                @csrf @method('DELETE')
                                <button class="text-xs text-rose-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

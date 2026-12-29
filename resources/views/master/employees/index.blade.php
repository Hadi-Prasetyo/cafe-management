@extends('layouts.app')
@section('title', 'Master Karyawan')

@section('content')
<div class="space-y-6" x-data="{ showForm: false }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-stone-600">Kelola data karyawan, akun login, jabatan, dan penempatan outlet.</p>
        <button @click="showForm = !showForm" class="px-4 py-2 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">
            + Tambah Karyawan
        </button>
    </div>

    <div x-show="showForm" style="display:none;" class="bg-white rounded-2xl border border-stone-200 p-5">
        <h2 class="font-semibold text-stone-900 mb-4">Tambah Karyawan Baru</h2>
        <form method="POST" action="{{ route('master.employees.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Nama Lengkap</label>
                <input name="name" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">NIK / Kode Karyawan</label>
                <input name="nik" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" placeholder="KK-006">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Email Login</label>
                <input name="email" type="email" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Kata Sandi Awal</label>
                <input name="password" type="password" required value="password" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Role Sistem</label>
                <select name="role" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                    <option value="employee">Karyawan</option>
                    <option value="manager">Manager / Supervisor</option>
                    <option value="finance">Admin Keuangan</option>
                    <option value="owner">Owner</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Outlet</label>
                <select name="outlet_id" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}">{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Jabatan</label>
                <select name="position_id" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                    @foreach($positions as $p)
                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Tanggal Bergabung</label>
                <input name="join_date" type="date" value="{{ now()->toDateString() }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">No. HP / WhatsApp</label>
                <input name="phone" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Bank</label>
                <input name="bank_name" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" placeholder="BCA / BRI / Mandiri">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">No. Rekening</label>
                <input name="bank_account" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Atas Nama Rekening</label>
                <input name="bank_holder" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div class="md:col-span-3 flex justify-end gap-2">
                <button type="button" @click="showForm = false" class="px-4 py-2 rounded-xl border border-stone-300 text-sm">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">Simpan Karyawan</button>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-stone-500 uppercase bg-stone-50 border-b border-stone-200">
                    <tr>
                        <th class="px-4 py-3">NIK & Nama</th>
                        <th class="px-4 py-3">Jabatan / Outlet</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Rekening</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($employees as $emp)
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-medium text-stone-900">{{ $emp->user->name }}</p>
                            <p class="text-xs text-stone-500">{{ $emp->nik }} · {{ $emp->user->email }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-stone-800">{{ $emp->position->name }}</p>
                            <p class="text-xs text-stone-500">{{ $emp->outlet->name }}</p>
                        </td>
                        <td class="px-4 py-3 capitalize">{{ $emp->user->getRoleNames()->first() }}</td>
                        <td class="px-4 py-3 text-xs text-stone-600">
                            {{ $emp->bank_name ? "{$emp->bank_name} - {$emp->bank_account}" : '-' }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $emp->status === 'aktif' ? 'bg-emerald-100 text-emerald-700' : 'bg-stone-200 text-stone-600' }}">
                                {{ ucfirst($emp->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if($emp->status === 'aktif')
                            <form method="POST" action="{{ route('master.employees.destroy', $emp) }}" onsubmit="return confirm('Nonaktifkan karyawan ini?')">
                                @csrf @method('DELETE')
                                <button class="text-xs text-rose-600 hover:underline">Nonaktifkan</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

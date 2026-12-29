@extends('layouts.app')
@section('title', 'Perizinan & Cuti')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    @if(auth()->user()->employee)
    <div class="bg-white rounded-2xl border border-stone-200 p-5 h-fit">
        <h2 class="font-semibold text-stone-900 mb-4">Ajukan Izin / Cuti / Sakit</h2>
        <form method="POST" action="{{ route('leaves.store') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Jenis Izin</label>
                <select name="leave_type_id" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                    @foreach($leaveTypes as $lt)
                        <option value="{{ $lt->id }}">
                            {{ $lt->name }} {{ $lt->is_paid ? '(Dibayar)' : '(Potong Gaji)' }} {{ $lt->requires_attachment ? '· Wajib Lampiran' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Tanggal Mulai</label>
                    <input type="date" name="start_date" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Tanggal Selesai</label>
                    <input type="date" name="end_date" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Alasan</label>
                <textarea name="reason" rows="3" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Lampiran (Surat Dokter / Bukti, opsional)</label>
                <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-stone-600">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">
                Kirim Pengajuan
            </button>
        </form>
    </div>
    @endif

    <div class="{{ auth()->user()->employee ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-2xl border border-stone-200 p-5">
        <h2 class="font-semibold text-stone-900 mb-4">Daftar Pengajuan Izin & Cuti</h2>
        <div class="space-y-3">
            @forelse($requests as $req)
            <div class="rounded-xl border border-stone-200 p-4 flex flex-wrap items-start justify-between gap-3">
                <div class="space-y-1 text-sm">
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-stone-900">{{ $req->employee->user->name }}</span>
                        <span class="text-xs px-2 py-0.5 rounded-full bg-stone-100 text-stone-700">{{ $req->leaveType->name }}</span>
                    </div>
                    <p class="text-xs text-stone-600">
                        {{ $req->start_date->format('d/m/Y') }} – {{ $req->end_date->format('d/m/Y') }} ({{ $req->total_days }} hari)
                    </p>
                    <p class="text-xs text-stone-500">Alasan: {{ $req->reason }}</p>
                    @if($req->attachment_path)
                        <a href="{{ route('leaves.attachment', $req) }}" target="_blank" class="inline-block text-xs text-amber-700 underline">Lihat Lampiran</a>
                    @endif
                </div>
                <div class="flex items-center gap-2">
                    @if($req->status === 'pending' && $canApprove)
                        <form method="POST" action="{{ route('leaves.decide', $req) }}">
                            @csrf
                            <input type="hidden" name="decision" value="approved">
                            <button class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium">Setujui</button>
                        </form>
                        <form method="POST" action="{{ route('leaves.decide', $req) }}">
                            @csrf
                            <input type="hidden" name="decision" value="rejected">
                            <button class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-medium">Tolak</button>
                        </form>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $req->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($req->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                            {{ $req->status === 'approved' ? 'Disetujui' : ($req->status === 'rejected' ? 'Ditolak' : 'Menunggu') }}
                        </span>
                    @endif
                </div>
            </div>
            @empty
            <p class="text-sm text-stone-500 text-center py-8">Belum ada pengajuan izin.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $requests->links() }}</div>
    </div>
</div>
@endsection

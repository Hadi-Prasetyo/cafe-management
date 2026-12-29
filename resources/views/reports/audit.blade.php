@extends('layouts.app')
@section('title', 'Audit Log & Export Laporan')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-stone-200 p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="font-semibold text-stone-900">Export Data Operasional</h2>
            <p class="text-xs text-stone-500">Unduh laporan stok & nilai persediaan dalam format Excel (.xlsx).</p>
        </div>
        <a href="{{ route('reports.inventory.export') }}" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-medium">
            Export Laporan Inventori (.xlsx)
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
        <div class="p-4 border-b border-stone-200">
            <h3 class="font-semibold text-stone-900">Jejak Aktivitas Sistem (Audit Log)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-stone-50 border-b border-stone-200 text-stone-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Pengguna</th>
                        <th class="px-4 py-3">Aktivitas</th>
                        <th class="px-4 py-3">Objek</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($activities as $act)
                    <tr>
                        <td class="px-4 py-2.5 whitespace-nowrap">{{ $act->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-2.5">{{ $act->causer?->name ?? 'Sistem' }}</td>
                        <td class="px-4 py-2.5 capitalize">{{ $act->description }}</td>
                        <td class="px-4 py-2.5 font-mono text-stone-500">{{ class_basename($act->subject_type ?? '') }} #{{ $act->subject_id }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-stone-500">Belum ada catatan aktivitas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-stone-100">{{ $activities->links() }}</div>
    </div>
</div>
@endsection

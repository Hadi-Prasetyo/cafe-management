@extends('layouts.app')
@section('title', 'Master Outlet & Radius GPS')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-2xl border border-stone-200 p-5 h-fit">
        <h2 class="font-semibold text-stone-900 mb-4">Tambah Outlet Baru</h2>
        <form method="POST" action="{{ route('master.outlets.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Nama Outlet</label>
                <input name="name" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" placeholder="KopiKita Cabang 2">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Kode Outlet</label>
                <input name="code" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" placeholder="OUT-02">
            </div>
            <div>
                <label class="block text-xs font-medium text-stone-600 mb-1">Alamat</label>
                <textarea name="address" rows="2" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Latitude</label>
                    <input id="new_lat" name="latitude" type="number" step="0.0000001" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" placeholder="-7.9465289">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Longitude</label>
                    <input id="new_lng" name="longitude" type="number" step="0.0000001" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm" placeholder="112.6156684">
                </div>
            </div>
            <button type="button" onclick="ambilGpsOutlet()" class="w-full py-1.5 px-3 rounded-lg border border-amber-300 bg-amber-50 text-amber-800 text-xs font-medium hover:bg-amber-100">
                Gunakan Lokasi GPS Saya Saat Ini
            </button>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Radius Absen (meter)</label>
                    <input name="radius_meters" type="number" value="100" min="10" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-600 mb-1">Zona Waktu</label>
                    <select name="timezone" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                        <option value="Asia/Jakarta">WIB (Asia/Jakarta)</option>
                        <option value="Asia/Makassar">WITA (Asia/Makassar)</option>
                        <option value="Asia/Jayapura">WIT (Asia/Jayapura)</option>
                    </select>
                </div>
            </div>
            <label class="flex items-center gap-2 text-xs text-stone-700">
                <input type="checkbox" name="strict_geofence" value="1" checked class="rounded border-stone-300 text-amber-700">
                <span>Tolak absensi jika di luar radius (ketat)</span>
            </label>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium">
                Simpan Outlet
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-200 p-5">
        <h2 class="font-semibold text-stone-900 mb-4">Daftar Outlet ({{ $outlets->count() }})</h2>
        <div class="space-y-3">
            @foreach($outlets as $outlet)
            <div class="rounded-xl border border-stone-200 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <span class="text-xs font-mono text-stone-500">{{ $outlet->code }}</span>
                        <h3 class="font-semibold text-stone-900">{{ $outlet->name }}</h3>
                        <p class="text-xs text-stone-500 mt-0.5">{{ $outlet->address }}</p>
                        <p class="text-xs text-stone-600 mt-1">
                            GPS: {{ $outlet->latitude ?? '-' }}, {{ $outlet->longitude ?? '-' }}
                            · Radius: <strong>{{ $outlet->radius_meters }} m</strong>
                            · Mode: <strong>{{ $outlet->strict_geofence ? 'Ketat' : 'Flag saja' }}</strong>
                            · {{ $outlet->employees_count }} karyawan
                        </p>
                    </div>
                    <form method="POST" action="{{ route('master.outlets.destroy', $outlet) }}" onsubmit="return confirm('Hapus outlet ini?')">
                        @csrf @method('DELETE')
                        <button class="text-xs text-rose-600 hover:underline">Hapus</button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function ambilGpsOutlet() {
    if (!navigator.geolocation) return alert('Browser tidak mendukung GPS.');
    navigator.geolocation.getCurrentPosition(
        pos => {
            document.getElementById('new_lat').value = pos.coords.latitude.toFixed(7);
            document.getElementById('new_lng').value = pos.coords.longitude.toFixed(7);
        },
        err => alert('Gagal mengambil lokasi: ' + err.message),
        { enableHighAccuracy: true }
    );
}
</script>
@endpush

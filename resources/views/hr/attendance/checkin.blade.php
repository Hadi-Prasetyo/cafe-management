@extends('layouts.app')
@section('title', 'Absen Foto & GPS')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Check-in / Check-out Camera + GPS Card --}}
    <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-4">
        <div>
            <h2 class="font-semibold text-stone-900">Absensi Hari Ini — {{ $today->translatedFormat('l, d F Y') }}</h2>
            <p class="text-xs text-stone-500 mt-0.5">
                Outlet: <strong>{{ $employee->outlet->name }}</strong>
                (Radius: {{ $employee->outlet->radius_meters }} m)
                @if($todaySchedule?->shift)
                    · Shift: <strong>{{ $todaySchedule->shift->name }}</strong> ({{ substr($todaySchedule->shift->start_time,0,5) }}–{{ substr($todaySchedule->shift->end_time,0,5) }})
                @endif
            </p>
        </div>

        @if($todayAttendance?->check_in_at && $todayAttendance?->check_out_at)
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                Absensi hari ini sudah lengkap. Masuk pukul <strong>{{ $todayAttendance->check_in_at->format('H:i') }}</strong>,
                pulang pukul <strong>{{ $todayAttendance->check_out_at->format('H:i') }}</strong>.
            </div>
        @else
            {{-- GPS status banner --}}
            <div id="gpsStatus" class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                Mendeteksi lokasi GPS... Pastikan izin lokasi browser aktif.
            </div>

            {{-- Camera preview --}}
            <div class="relative rounded-xl overflow-hidden bg-stone-900 aspect-[4/3] flex items-center justify-center">
                <video id="cameraVideo" autoplay playsinline muted class="w-full h-full object-cover"></video>
                <img id="photoPreview" class="hidden w-full h-full object-cover" alt="Preview Selfie">
                <canvas id="captureCanvas" class="hidden"></canvas>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="button" id="btnCapture" onclick="capturePhoto()"
                        class="flex-1 py-2.5 px-4 rounded-xl bg-stone-900 hover:bg-stone-800 text-white text-sm font-medium">
                    Ambil Foto Selfie
                </button>
                <button type="button" id="btnRetake" onclick="retakePhoto()"
                        class="hidden py-2.5 px-4 rounded-xl border border-stone-300 text-stone-700 text-sm font-medium">
                    Ulangi Foto
                </button>
            </div>

            {{-- Fallback file input if camera API blocked --}}
            <div class="text-xs text-stone-500">
                Kamera tidak muncul?
                <label class="text-amber-700 underline cursor-pointer">
                    Pilih/ambil foto manual
                    <input type="file" accept="image/*" capture="user" class="hidden" onchange="handleManualPhoto(this)">
                </label>
            </div>

            @php $isCheckOut = (bool) $todayAttendance?->check_in_at; @endphp
            <form id="attendanceForm" method="POST"
                  action="{{ $isCheckOut ? route('attendance.checkout.store') : route('attendance.checkin.store') }}"
                  class="space-y-3">
                @csrf
                <input type="hidden" name="photo" id="inputPhoto" required>
                <input type="hidden" name="latitude" id="inputLat" required>
                <input type="hidden" name="longitude" id="inputLng" required>
                <input type="hidden" name="accuracy" id="inputAcc">

                <button type="submit" id="btnSubmit" disabled
                        class="w-full py-3 rounded-xl bg-amber-700 hover:bg-amber-800 disabled:bg-stone-300 disabled:cursor-not-allowed text-white font-semibold text-sm transition">
                    {{ $isCheckOut ? 'Kirim Absen Pulang' : 'Kirim Absen Masuk' }}
                </button>
            </form>
        @endif
    </div>

    {{-- Recent History --}}
    <div class="bg-white rounded-2xl border border-stone-200 p-5">
        <h3 class="font-semibold text-stone-900 mb-4">Riwayat Absensi Terakhir</h3>
        <div class="space-y-2.5">
            @forelse($recentAttendances as $att)
            <div class="rounded-xl border border-stone-200 p-3 flex items-center justify-between gap-3 text-sm">
                <div>
                    <p class="font-medium text-stone-900">{{ $att->date->translatedFormat('D, d M Y') }}</p>
                    <p class="text-xs text-stone-500">
                        Masuk: {{ $att->check_in_at?->format('H:i') ?? '-' }}
                        · Pulang: {{ $att->check_out_at?->format('H:i') ?? '-' }}
                        @if($att->late_minutes > 0)
                            · <span class="text-amber-700 font-medium">Telat {{ $att->late_minutes }} mnt</span>
                        @endif
                    </p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $att->status === 'hadir' ? 'bg-emerald-100 text-emerald-700' : ($att->status === 'telat' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                    {{ ucfirst($att->status) }}
                </span>
            </div>
            @empty
            <p class="text-sm text-stone-500 text-center py-8">Belum ada riwayat absensi.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const outletLat = {{ $employee->outlet->latitude ?? 'null' }};
const outletLng = {{ $employee->outlet->longitude ?? 'null' }};
const outletRadius = {{ $employee->outlet->radius_meters ?? 100 }};
let hasGps = false;
let hasPhoto = false;

function updateSubmitState() {
    const btn = document.getElementById('btnSubmit');
    if (btn) btn.disabled = !(hasGps && hasPhoto);
}

function haversine(lat1, lon1, lat2, lon2) {
    const R = 6371000;
    const toRad = d => d * Math.PI / 180;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a = Math.sin(dLat/2)**2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon/2)**2;
    return Math.round(2 * R * Math.asin(Math.sqrt(a)));
}

async function initCamera() {
    const video = document.getElementById('cameraVideo');
    if (!video || !navigator.mediaDevices?.getUserMedia) return;
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: 640, height: 480 }, audio: false });
        video.srcObject = stream;
    } catch (e) {
        console.warn('Kamera tidak tersedia:', e.message);
    }
}

function initGps() {
    const statusEl = document.getElementById('gpsStatus');
    if (!statusEl || !navigator.geolocation) return;
    navigator.geolocation.watchPosition(
        pos => {
            const { latitude, longitude, accuracy } = pos.coords;
            document.getElementById('inputLat').value = latitude.toFixed(7);
            document.getElementById('inputLng').value = longitude.toFixed(7);
            document.getElementById('inputAcc').value = accuracy ? accuracy.toFixed(1) : '';
            hasGps = true;

            let distText = '';
            let inRange = true;
            if (outletLat !== null && outletLng !== null) {
                const dist = haversine(latitude, longitude, outletLat, outletLng);
                inRange = dist <= outletRadius;
                distText = ` · Jarak ke outlet: ${dist} m (batas ${outletRadius} m)`;
            }

            statusEl.className = inRange
                ? 'rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-900'
                : 'rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-900';
            statusEl.textContent = `GPS Terkunci (${latitude.toFixed(5)}, ${longitude.toFixed(5)}, akurasi ±${Math.round(accuracy)} m)${distText}`;
            updateSubmitState();
        },
        err => {
            statusEl.className = 'rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-900';
            statusEl.textContent = 'Gagal mendapatkan lokasi GPS: ' + err.message;
        },
        { enableHighAccuracy: true, maximumAge: 5000, timeout: 15000 }
    );
}

function capturePhoto() {
    const video = document.getElementById('cameraVideo');
    const canvas = document.getElementById('captureCanvas');
    const preview = document.getElementById('photoPreview');
    if (!video.videoWidth) {
        alert('Kamera belum siap. Gunakan opsi pilih/ambil foto manual di bawah.');
        return;
    }
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);
    const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
    setPhotoData(dataUrl);
}

function handleManualPhoto(input) {
    if (!input.files?.[0]) return;
    const reader = new FileReader();
    reader.onload = e => setPhotoData(e.target.result);
    reader.readAsDataURL(input.files[0]);
}

function setPhotoData(dataUrl) {
    document.getElementById('inputPhoto').value = dataUrl;
    const preview = document.getElementById('photoPreview');
    preview.src = dataUrl;
    preview.classList.remove('hidden');
    document.getElementById('cameraVideo').classList.add('hidden');
    document.getElementById('btnRetake').classList.remove('hidden');
    hasPhoto = true;
    updateSubmitState();
}

function retakePhoto() {
    document.getElementById('inputPhoto').value = '';
    document.getElementById('photoPreview').classList.add('hidden');
    document.getElementById('cameraVideo').classList.remove('hidden');
    document.getElementById('btnRetake').classList.add('hidden');
    hasPhoto = false;
    updateSubmitState();
}

document.addEventListener('DOMContentLoaded', () => {
    initCamera();
    initGps();
});
</script>
@endpush

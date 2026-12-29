<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Schedule;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    public function checkinPage(): View
    {
        $employee = Auth::user()->employee?->load('outlet', 'position');
        abort_unless($employee, 403, 'Hanya akun karyawan yang dapat mengakses halaman absensi.');

        $today = Carbon::today($employee->outlet->timezone ?? 'Asia/Jakarta');
        $todaySchedule = Schedule::with('shift')
            ->where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->first();

        $todayAttendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->first();

        $recentAttendances = Attendance::with('schedule.shift')
            ->where('employee_id', $employee->id)
            ->orderByDesc('date')
            ->limit(10)
            ->get();

        return view('hr.attendance.checkin', compact(
            'employee',
            'today',
            'todaySchedule',
            'todayAttendance',
            'recentAttendances',
        ));
    }

    public function storeCheckIn(Request $request, AttendanceService $service): RedirectResponse
    {
        $employee = Auth::user()->employee?->load('outlet');
        abort_unless($employee, 403);

        $data = $request->validate([
            'photo' => ['required', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
        ], [
            'photo.required' => 'Foto selfie wajib diambil terlebih dahulu.',
            'latitude.required' => 'Lokasi GPS belum terdeteksi.',
        ]);

        try {
            $service->checkIn(
                employee: $employee,
                photoDataUrl: $data['photo'],
                lat: (float) $data['latitude'],
                lng: (float) $data['longitude'],
                accuracy: isset($data['accuracy']) ? (float) $data['accuracy'] : null,
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Absen masuk berhasil dicatat.');
    }

    public function storeCheckOut(Request $request, AttendanceService $service): RedirectResponse
    {
        $employee = Auth::user()->employee?->load('outlet');
        abort_unless($employee, 403);

        $data = $request->validate([
            'photo' => ['required', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $service->checkOut(
                employee: $employee,
                photoDataUrl: $data['photo'],
                lat: (float) $data['latitude'],
                lng: (float) $data['longitude'],
                accuracy: isset($data['accuracy']) ? (float) $data['accuracy'] : null,
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Absen pulang berhasil dicatat.');
    }

    public function index(Request $request): View
    {
        $dateFrom = $request->from ?? Carbon::today('Asia/Jakarta')->startOfMonth()->toDateString();
        $dateTo = $request->to ?? Carbon::today('Asia/Jakarta')->toDateString();

        $attendances = Attendance::with(['employee.user', 'employee.position', 'schedule.shift', 'verifier'])
            ->whereBetween('date', [$dateFrom, $dateTo])
            ->when($request->flagged === '1', fn ($q) => $q->where('is_flagged', true))
            ->orderByDesc('date')
            ->orderByDesc('check_in_at')
            ->paginate(25)
            ->withQueryString();

        return view('hr.attendance.index', compact('attendances', 'dateFrom', 'dateTo'));
    }

    public function verify(Attendance $attendance): RedirectResponse
    {
        $attendance->update([
            'is_flagged' => false,
            'verified_by' => Auth::id(),
            'verified_at' => now(),
        ]);

        return back()->with('success', 'Data absensi berhasil diverifikasi.');
    }

    public function photo(Attendance $attendance, string $type): StreamedResponse
    {
        $user = Auth::user();
        $isOwnerOrManager = $user->hasAnyRole(['owner', 'manager']);
        $isSelf = $user->employee && $user->employee->id === $attendance->employee_id;

        abort_unless($isOwnerOrManager || $isSelf, 403);

        $path = $type === 'out' ? $attendance->check_out_photo : $attendance->check_in_photo;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}

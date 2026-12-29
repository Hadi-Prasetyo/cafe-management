<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\ShiftSwapRequest;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $weekStart = $request->week
            ? Carbon::parse($request->week, 'Asia/Jakarta')->startOfWeek(Carbon::MONDAY)
            : Carbon::now('Asia/Jakarta')->startOfWeek(Carbon::MONDAY);

        $days = collect();
        for ($i = 0; $i < 7; $i++) {
            $days->push($weekStart->copy()->addDays($i));
        }
        $weekEnd = $days->last();

        $user = Auth::user();
        $canManage = $user->hasAnyRole(['owner', 'manager']);

        $employees = Employee::with(['user', 'position', 'outlet'])
            ->where('status', 'aktif')
            ->when(! $canManage && $user->employee, fn ($q) => $q->where('id', $user->employee->id))
            ->orderBy('nik')
            ->get();

        $schedules = Schedule::with('shift')
            ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->whereIn('employee_id', $employees->pluck('id'))
            ->get()
            ->groupBy(fn ($s) => $s->employee_id.'_'.$s->date->toDateString());

        $shifts = Shift::where('is_active', true)->orderBy('start_time')->get();

        $swapRequests = ShiftSwapRequest::with([
            'requester.user',
            'target.user',
            'requesterSchedule.shift',
            'targetSchedule.shift',
        ])
            ->when(! $canManage && $user->employee, function ($q) use ($user) {
                $q->where('requester_id', $user->employee->id)
                    ->orWhere('target_id', $user->employee->id);
            })
            ->latest()
            ->limit(15)
            ->get();

        $allActiveEmployees = Employee::with('user')->where('status', 'aktif')->orderBy('nik')->get();

        return view('hr.schedules.index', compact(
            'weekStart',
            'days',
            'employees',
            'schedules',
            'shifts',
            'canManage',
            'swapRequests',
            'allActiveEmployees',
        ));
    }

    public function upsert(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'date' => ['required', 'date'],
            'shift_id' => ['nullable', 'exists:shifts,id'],
            'status' => ['required', 'in:scheduled,off,leave'],
        ]);

        if ($data['status'] === 'off') {
            $data['shift_id'] = null;
        }

        $existing = Schedule::where('employee_id', $data['employee_id'])
            ->whereDate('date', $data['date'])
            ->first();

        if ($existing) {
            $existing->update(['shift_id' => $data['shift_id'], 'status' => $data['status']]);
        } else {
            Schedule::create($data);
        }

        return back()->with('success', 'Jadwal shift diperbarui.');
    }

    public function copyPreviousWeek(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'week_start' => ['required', 'date'],
        ]);

        $targetStart = Carbon::parse($data['week_start'])->startOfWeek(Carbon::MONDAY);
        $prevStart = $targetStart->copy()->subWeek();
        $prevEnd = $prevStart->copy()->endOfWeek(Carbon::SUNDAY);

        $prevSchedules = Schedule::whereBetween('date', [$prevStart->toDateString(), $prevEnd->toDateString()])
            ->where('status', 'scheduled')
            ->get();

        $copied = 0;
        foreach ($prevSchedules as $ps) {
            $newDate = $ps->date->copy()->addWeek()->toDateString();
            $exists = Schedule::where('employee_id', $ps->employee_id)->whereDate('date', $newDate)->exists();
            if (! $exists) {
                Schedule::create(['employee_id' => $ps->employee_id, 'date' => $newDate, 'shift_id' => $ps->shift_id, 'status' => 'scheduled']);
                $copied++;
            }
        }

        return back()->with('success', "Berhasil menyalin {$copied} jadwal dari minggu sebelumnya.");
    }

    public function requestSwap(Request $request): RedirectResponse
    {
        $employee = Auth::user()->employee;
        if (! $employee) {
            return back()->with('error', 'Akun Anda belum terhubung dengan data karyawan.');
        }

        $data = $request->validate([
            'requester_schedule_id' => ['required', 'exists:schedules,id'],
            'target_id' => ['required', 'exists:employees,id', 'not_in:'.$employee->id],
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'target_id.not_in' => 'Tidak dapat mengajukan tukar shift dengan diri sendiri.',
        ]);

        $reqSchedule = Schedule::where('id', $data['requester_schedule_id'])
            ->where('employee_id', $employee->id)
            ->firstOrFail();

        $targetSchedule = Schedule::where('employee_id', $data['target_id'])
            ->whereDate('date', $reqSchedule->date->toDateString())
            ->first();

        ShiftSwapRequest::create([
            'requester_id' => $employee->id,
            'target_id' => $data['target_id'],
            'requester_schedule_id' => $reqSchedule->id,
            'target_schedule_id' => $targetSchedule?->id,
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'Permintaan tukar shift berhasil diajukan.');
    }

    public function decideSwap(Request $request, ShiftSwapRequest $swap): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
        ]);

        if ($swap->status !== 'pending') {
            return back()->with('error', 'Permintaan tukar shift sudah diproses.');
        }

        DB::transaction(function () use ($swap, $data) {
            if ($data['decision'] === 'approved') {
                $reqSched = $swap->requesterSchedule;
                $tgtSched = $swap->targetSchedule;

                if ($tgtSched) {
                    $tmpShift = $reqSched->shift_id;
                    $reqSched->update(['shift_id' => $tgtSched->shift_id]);
                    $tgtSched->update(['shift_id' => $tmpShift]);
                } else {
                    // Target has no schedule on that day: transfer the shift
                    Schedule::updateOrCreate(
                        ['employee_id' => $swap->target_id, 'date' => $reqSched->date->toDateString()],
                        ['shift_id' => $reqSched->shift_id, 'status' => 'scheduled']
                    );
                    $reqSched->update(['shift_id' => null, 'status' => 'off']);
                }
            }

            $swap->update([
                'status' => $data['decision'],
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);
        });

        return back()->with('success', $data['decision'] === 'approved' ? 'Tukar shift disetujui.' : 'Tukar shift ditolak.');
    }
}

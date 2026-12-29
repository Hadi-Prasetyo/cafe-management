<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Schedule;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeaveController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $canApprove = $user->hasAnyRole(['owner', 'manager']);

        $leaveTypes = LeaveType::where('is_active', true)->orderBy('name')->get();
        $requests = LeaveRequest::with(['employee.user', 'employee.position', 'leaveType', 'approver'])
            ->when(! $canApprove && $user->employee, fn ($q) => $q->where('employee_id', $user->employee->id))
            ->latest()
            ->paginate(20);

        return view('hr.leaves.index', compact('leaveTypes', 'requests', 'canApprove'));
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = Auth::user()->employee;
        if (! $employee) {
            return back()->with('error', 'Akun Anda tidak terhubung ke data karyawan.');
        }

        $data = $request->validate([
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $leaveType = LeaveType::findOrFail($data['leave_type_id']);
        if ($leaveType->requires_attachment && ! $request->hasFile('attachment')) {
            return back()->with('error', "Jenis izin {$leaveType->name} wajib melampirkan bukti (surat dokter/dokumen).");
        }

        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        $totalDays = (int) $start->diffInDays($end) + 1;

        if ($leaveType->annual_quota > 0) {
            $usedDays = (int) LeaveRequest::where('employee_id', $employee->id)
                ->where('leave_type_id', $leaveType->id)
                ->where('status', 'approved')
                ->whereYear('start_date', $start->year)
                ->sum('total_days');

            if (($usedDays + $totalDays) > $leaveType->annual_quota) {
                $sisa = max(0, $leaveType->annual_quota - $usedDays);

                return back()->with('error', "Kuota {$leaveType->name} tidak mencukupi (sisa {$sisa} hari).");
            }
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('leaves/'.now()->format('Y/m'), 'local');
        }

        LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'total_days' => $totalDays,
            'reason' => $data['reason'],
            'attachment_path' => $attachmentPath,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Pengajuan izin berhasil dikirim dan menunggu persetujuan.');
    }

    public function decide(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'rejection_note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Pengajuan izin sudah diproses sebelumnya.');
        }

        DB::transaction(function () use ($leaveRequest, $data) {
            $leaveRequest->update([
                'status' => $data['decision'],
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'rejection_note' => $data['rejection_note'] ?? null,
            ]);

            if ($data['decision'] === 'approved') {
                $attStatus = match ($leaveRequest->leaveType->code) {
                    'SAKIT' => 'sakit',
                    'CUTI' => 'cuti',
                    default => 'izin',
                };

                foreach (CarbonPeriod::create($leaveRequest->start_date, $leaveRequest->end_date) as $date) {
                    $dateStr = $date->toDateString();

                    $sched = Schedule::where('employee_id', $leaveRequest->employee_id)
                        ->whereDate('date', $dateStr)
                        ->first();
                    if ($sched) {
                        $sched->update(['status' => 'leave', 'note' => $leaveRequest->leaveType->name]);
                    } else {
                        Schedule::create(['employee_id' => $leaveRequest->employee_id, 'date' => $dateStr, 'status' => 'leave', 'note' => $leaveRequest->leaveType->name]);
                    }

                    $att = Attendance::where('employee_id', $leaveRequest->employee_id)
                        ->whereDate('date', $dateStr)
                        ->first();
                    if ($att) {
                        $att->update(['status' => $attStatus, 'note' => $leaveRequest->leaveType->name.': '.$leaveRequest->reason]);
                    } else {
                        Attendance::create(['employee_id' => $leaveRequest->employee_id, 'date' => $dateStr, 'status' => $attStatus, 'note' => $leaveRequest->leaveType->name.': '.$leaveRequest->reason]);
                    }
                }
            }
        });

        return back()->with('success', $data['decision'] === 'approved' ? 'Izin disetujui dan jadwal diperbarui.' : 'Pengajuan izin ditolak.');
    }

    public function attachment(LeaveRequest $leaveRequest): StreamedResponse
    {
        $user = Auth::user();
        abort_unless(
            $user->hasAnyRole(['owner', 'manager']) || ($user->employee && $user->employee->id === $leaveRequest->employee_id),
            403
        );
        abort_unless($leaveRequest->attachment_path && Storage::disk('local')->exists($leaveRequest->attachment_path), 404);

        return Storage::disk('local')->response($leaveRequest->attachment_path);
    }
}

<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class AttendanceService
{
    public const EARTH_RADIUS_METERS = 6371000;

    public function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lng1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lng2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
        ));

        return (int) round($angle * self::EARTH_RADIUS_METERS);
    }

    public function checkIn(
        Employee $employee,
        string $photoDataUrl,
        float $lat,
        float $lng,
        ?float $accuracy = null,
        ?Carbon $now = null,
    ): Attendance {
        $now = $now ?? Carbon::now($employee->outlet->timezone ?? 'Asia/Jakarta');
        $today = $now->toDateString();

        $existing = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->first();

        if ($existing && $existing->check_in_at) {
            throw new RuntimeException('Anda sudah melakukan absen masuk hari ini.');
        }

        $outlet = $employee->outlet;
        $distance = null;
        $isFlagged = false;
        $flagReason = null;

        if ($outlet->latitude !== null && $outlet->longitude !== null) {
            $distance = $this->distanceMeters($lat, $lng, $outlet->latitude, $outlet->longitude);
            if ($distance > $outlet->radius_meters) {
                if ($outlet->strict_geofence) {
                    throw new RuntimeException(
                        "Lokasi Anda berada di luar radius outlet ({$distance} m dari batas {$outlet->radius_meters} m)."
                    );
                }
                $isFlagged = true;
                $flagReason = "Di luar radius ({$distance} m > {$outlet->radius_meters} m)";
            }
        }

        if ($accuracy !== null && $accuracy > 150) {
            $isFlagged = true;
            $flagReason = trim(($flagReason ? $flagReason.'; ' : '')."Akurasi GPS rendah ({$accuracy} m)");
        }

        $schedule = Schedule::with('shift')
            ->where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->where('status', 'scheduled')
            ->first();

        $lateMinutes = 0;
        $status = 'hadir';

        if ($schedule && $schedule->shift) {
            $shiftStart = Carbon::parse($today.' '.$schedule->shift->start_time, $now->timezone);
            $tolerance = $schedule->shift->late_tolerance_minutes ?? 0;
            $deadline = $shiftStart->copy()->addMinutes($tolerance);
            if ($now->greaterThan($deadline)) {
                $lateMinutes = (int) $shiftStart->diffInMinutes($now);
                $status = 'telat';
            }
        }

        $photoPath = $this->storeAttendancePhoto($photoDataUrl, $employee->id, 'in', $now, $lat, $lng);

        $payload = [
            'schedule_id' => $schedule?->id,
            'check_in_at' => $now,
            'check_in_lat' => $lat,
            'check_in_lng' => $lng,
            'check_in_accuracy' => $accuracy,
            'check_in_distance_m' => $distance,
            'check_in_photo' => $photoPath,
            'late_minutes' => $lateMinutes,
            'status' => $status,
            'is_flagged' => $isFlagged,
            'flag_reason' => $flagReason,
        ];

        if ($existing) {
            $existing->update($payload);

            return $existing->fresh();
        }

        return Attendance::create($payload + [
            'employee_id' => $employee->id,
            'date' => $today,
        ]);
    }

    public function checkOut(
        Employee $employee,
        string $photoDataUrl,
        float $lat,
        float $lng,
        ?float $accuracy = null,
        ?Carbon $now = null,
    ): Attendance {
        $now = $now ?? Carbon::now($employee->outlet->timezone ?? 'Asia/Jakarta');
        $today = $now->toDateString();

        $attendance = Attendance::with('schedule.shift')
            ->where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->first();

        if (! $attendance || ! $attendance->check_in_at) {
            throw new RuntimeException('Anda belum melakukan absen masuk hari ini.');
        }

        if ($attendance->check_out_at) {
            throw new RuntimeException('Anda sudah melakukan absen pulang hari ini.');
        }

        $outlet = $employee->outlet;
        $distance = null;
        $isFlagged = $attendance->is_flagged;
        $flagReason = $attendance->flag_reason;

        if ($outlet->latitude !== null && $outlet->longitude !== null) {
            $distance = $this->distanceMeters($lat, $lng, $outlet->latitude, $outlet->longitude);
            if ($distance > $outlet->radius_meters) {
                if ($outlet->strict_geofence) {
                    throw new RuntimeException(
                        "Lokasi absen pulang berada di luar radius outlet ({$distance} m dari batas {$outlet->radius_meters} m)."
                    );
                }
                $isFlagged = true;
                $flagReason = trim(($flagReason ? $flagReason.'; ' : '')."Check-out di luar radius ({$distance} m)");
            }
        }

        $earlyLeaveMinutes = 0;
        $overtimeMinutes = 0;

        if ($attendance->schedule && $attendance->schedule->shift) {
            $shift = $attendance->schedule->shift;
            $shiftStart = Carbon::parse($today.' '.$shift->start_time, $now->timezone);
            $shiftEnd = Carbon::parse($today.' '.$shift->end_time, $now->timezone);
            if ($shiftEnd->lessThanOrEqualTo($shiftStart)) {
                $shiftEnd->addDay();
            }

            if ($now->lessThan($shiftEnd)) {
                $earlyLeaveMinutes = (int) $now->diffInMinutes($shiftEnd);
            } elseif ($now->greaterThan($shiftEnd->copy()->addMinutes(15))) {
                $overtimeMinutes = (int) $shiftEnd->diffInMinutes($now);
            }
        }

        $photoPath = $this->storeAttendancePhoto($photoDataUrl, $employee->id, 'out', $now, $lat, $lng);

        $attendance->update([
            'check_out_at' => $now,
            'check_out_lat' => $lat,
            'check_out_lng' => $lng,
            'check_out_accuracy' => $accuracy,
            'check_out_distance_m' => $distance,
            'check_out_photo' => $photoPath,
            'early_leave_minutes' => $earlyLeaveMinutes,
            'overtime_minutes' => $overtimeMinutes,
            'is_flagged' => $isFlagged,
            'flag_reason' => $flagReason,
        ]);

        return $attendance->fresh();
    }

    public function markAbsentForDate(Carbon $date): int
    {
        $schedules = Schedule::whereDate('date', $date->toDateString())
            ->where('status', 'scheduled')
            ->get();

        $marked = 0;
        foreach ($schedules as $schedule) {
            $exists = Attendance::where('employee_id', $schedule->employee_id)
                ->whereDate('date', $date->toDateString())
                ->exists();

            if (! $exists) {
                Attendance::create([
                    'employee_id' => $schedule->employee_id,
                    'schedule_id' => $schedule->id,
                    'date' => $date->toDateString(),
                    'status' => 'alpa',
                    'note' => 'Ditandai alpa otomatis oleh sistem',
                ]);
                $marked++;
            }
        }

        return $marked;
    }

    protected function storeAttendancePhoto(
        string $photoDataUrl,
        int $employeeId,
        string $type,
        Carbon $now,
        float $lat,
        float $lng,
    ): string {
        $raw = $photoDataUrl;
        if (str_contains($raw, ',')) {
            [, $raw] = explode(',', $raw, 2);
        }

        $binary = base64_decode($raw, true);
        if ($binary === false || strlen($binary) < 10) {
            throw new RuntimeException('Data foto tidak valid. Silakan ambil ulang foto.');
        }

        $dir = sprintf('attendance/%s/%s', $now->format('Y'), $now->format('m'));
        $filename = sprintf('%d_%s_%s_%s.jpg', $employeeId, $type, $now->format('Ymd_His'), Str::random(6));
        $path = "{$dir}/{$filename}";

        // Add subtle timestamp & coordinate watermark with GD when valid image
        if (function_exists('imagecreatefromstring')) {
            $img = @imagecreatefromstring($binary);
            if ($img !== false) {
                $width = imagesx($img);
                $height = imagesy($img);
                $bg = imagecolorallocatealpha($img, 0, 0, 0, 55);
                $white = imagecolorallocate($img, 255, 255, 255);
                imagefilledrectangle($img, 0, max(0, $height - 34), $width, $height, $bg);
                $label = sprintf('%s | %.5f, %.5f', $now->format('d/m/Y H:i:s'), $lat, $lng);
                imagestring($img, 3, 10, max(4, $height - 24), $label, $white);

                ob_start();
                imagejpeg($img, null, 78);
                $binary = (string) ob_get_clean();
                imagedestroy($img);
            }
        }

        Storage::disk('local')->put($path, $binary);

        return $path;
    }
}

<?php

use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('attendance:mark-absent {--date=}', function (AttendanceService $service) {
    $date = $this->option('date')
        ? Carbon::parse($this->option('date'))
        : Carbon::yesterday('Asia/Jakarta');

    $count = $service->markAbsentForDate($date);
    $this->info("Berhasil menandai {$count} karyawan alpa untuk tanggal {$date->toDateString()}.");
})->purpose('Tandai karyawan terjadwal yang tidak absen menjadi alpa');

Schedule::command('attendance:mark-absent')->dailyAt('00:15')->timezone('Asia/Jakarta');

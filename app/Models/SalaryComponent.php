<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryComponent extends Model
{
    protected $fillable = [
        'name',
        'code',
        'type',
        'calc_method',
        'default_amount',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_amount' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function calcMethodLabel(): string
    {
        return match ($this->calc_method) {
            'fixed' => 'Nominal Tetap',
            'per_attendance' => 'Per Hari Hadir',
            'per_late_minute' => 'Per Menit Terlambat',
            'per_overtime_hour' => 'Per Jam Lembur',
            'per_absent_day' => 'Per Hari Alpa / Izin Tak Dibayar',
            'percentage_of_base' => 'Persentase dari Gaji Pokok (%)',
            default => $this->calc_method,
        };
    }
}

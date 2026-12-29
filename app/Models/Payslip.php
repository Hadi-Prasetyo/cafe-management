<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payslip extends Model
{
    protected $fillable = [
        'payroll_period_id',
        'employee_id',
        'base_salary',
        'total_earnings',
        'total_deductions',
        'cash_advance_deduction',
        'kpi_bonus',
        'net_salary',
        'snapshot_json',
        'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'base_salary' => 'float',
            'total_earnings' => 'float',
            'total_deductions' => 'float',
            'cash_advance_deduction' => 'float',
            'kpi_bonus' => 'float',
            'net_salary' => 'float',
            'snapshot_json' => 'array',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayslipItem::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeSalaryOverride extends Model
{
    protected $fillable = [
        'employee_id',
        'salary_component_id',
        'custom_base_salary',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'custom_base_salary' => 'float',
            'amount' => 'float',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(SalaryComponent::class, 'salary_component_id');
    }
}

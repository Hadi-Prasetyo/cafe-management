<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Position extends Model
{
    protected $fillable = [
        'name',
        'code',
        'description',
    ];

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function salaryTemplate(): HasOne
    {
        return $this->hasOne(SalaryTemplate::class);
    }

    public function kpiTemplate(): HasOne
    {
        return $this->hasOne(KpiTemplate::class);
    }
}

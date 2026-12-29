<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiEvaluation extends Model
{
    protected $fillable = [
        'employee_id',
        'period_month',
        'evaluator_id',
        'total_score',
        'grade',
        'bonus_amount',
        'feedback',
        'improvement_target',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total_score' => 'float',
            'bonus_amount' => 'float',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(KpiScore::class);
    }
}

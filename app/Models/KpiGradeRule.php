<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiGradeRule extends Model
{
    protected $fillable = [
        'grade',
        'min_score',
        'max_score',
        'bonus_amount',
        'label',
    ];

    protected function casts(): array
    {
        return [
            'min_score' => 'float',
            'max_score' => 'float',
            'bonus_amount' => 'float',
        ];
    }
}

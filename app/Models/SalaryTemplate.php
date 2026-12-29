<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalaryTemplate extends Model
{
    protected $fillable = [
        'position_id',
        'name',
        'base_salary',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'base_salary' => 'float',
        ];
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalaryTemplateItem::class);
    }
}

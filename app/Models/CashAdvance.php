<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class CashAdvance extends Model
{
    use LogsActivity;

    protected $fillable = [
        'employee_id',
        'amount',
        'installments',
        'reason',
        'status',
        'approved_by',
        'approved_at',
        'disbursed_at',
        'rejection_note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'installments' => 'integer',
            'approved_at' => 'datetime',
            'disbursed_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function installmentItems(): HasMany
    {
        return $this->hasMany(CashAdvanceInstallment::class);
    }

    public function remainingAmount(): float
    {
        return (float) $this->installmentItems()->whereNull('paid_at')->sum('amount');
    }
}

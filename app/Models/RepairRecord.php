<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class RepairRecord extends Model
{
    protected $primaryKey = 'repair_id';

    protected $fillable = [
        'appointment_id',
        'device_id',
        'diagnosis',
        'parts_used',
        'technician_notes',
        'repair_status',
        'cost_estimate',
        'final_cost',
        'cost_confirmed_by',
        'cost_confirmed_at',
        'date_completed',
    ];

    protected function casts(): array
    {
        return [
            'date_completed' => 'date',
            'cost_estimate' => 'decimal:2',
            'final_cost' => 'decimal:2',
            'cost_confirmed_at' => 'datetime',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id', 'appointment_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'device_id', 'device_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(RepairAssignment::class, 'repair_id', 'repair_id')->latest('assigned_at');
    }

    public function activeAssignments(): HasMany
    {
        return $this->hasMany(RepairAssignment::class, 'repair_id', 'repair_id')
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN role_type = 'primary' THEN 0 ELSE 1 END");
    }

    public function repairActivityLogs(): HasMany
    {
        return $this->hasMany(RepairActivityLog::class, 'repair_id', 'repair_id')->latest('created_at');
    }

    public function costConfirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cost_confirmed_by', 'user_id');
    }

    public function isAssignedTo(User $user): bool
    {
        return $this->activeAssignments()->where('technician_id', $user->user_id)->exists();
    }
}

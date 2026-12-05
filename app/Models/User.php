<?php

namespace App\Models;

use App\Enums\{RepairStatus, TechnicianSpecialty};
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\{HasMany, HasOne};
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'specialty', 'is_active'])]
#[Hidden(['password'])]
class User extends Authenticatable
{
    protected $primaryKey = 'user_id';

    protected $attributes = [
        'is_active' => true,
    ];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class, 'user_id', 'user_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'user_id', 'user_id');
    }

    public function repairAssignments(): HasMany
    {
        return $this->hasMany(RepairAssignment::class, 'technician_id', 'user_id');
    }

    public function activeRepairAssignments(): HasMany
    {
        return $this->hasMany(RepairAssignment::class, 'technician_id', 'user_id')
            ->where('is_active', true)
            ->whereHas('repairRecord', fn (Builder $q) => $q->whereIn('repair_status', RepairStatus::activeWorkloadValues()));
    }

    public function scopeTechnicians(Builder $query): Builder
    {
        return $query->where('role', 'technician')->where('is_active', true);
    }

    public function specialtyLabel(): string
    {
        if (! $this->specialty) {
            return 'General';
        }

        return TechnicianSpecialty::tryFrom($this->specialty)?->label() ?? ucfirst(str_replace('_', ' ', $this->specialty));
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}

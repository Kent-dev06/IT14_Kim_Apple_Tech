<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepairActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'repair_id',
        'user_id',
        'action',
        'from_status',
        'to_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function repairRecord(): BelongsTo
    {
        return $this->belongsTo(RepairRecord::class, 'repair_id', 'repair_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}

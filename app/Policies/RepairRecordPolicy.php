<?php

namespace App\Policies;

use App\Models\{RepairRecord, User};

class RepairRecordPolicy
{
    public function view(User $user, RepairRecord $repair): bool
    {
        if (in_array($user->role, ['admin', 'clerk'], true)) {
            return true;
        }

        if ($user->role === 'technician') {
            return $repair->isAssignedTo($user);
        }

        return $user->role === 'customer'
            && $repair->device?->customer?->user_id === $user->user_id;
    }

    public function assignTechnician(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function updateProgress(User $user, RepairRecord $repair): bool
    {
        return $user->role === 'technician' && $repair->isAssignedTo($user);
    }

    public function confirmCost(User $user, RepairRecord $repair): bool
    {
        return in_array($user->role, ['admin', 'clerk'], true);
    }

    public function manage(User $user, RepairRecord $repair): bool
    {
        return $user->can('manage-repairs');
    }

    public function delete(User $user, RepairRecord $repair): bool
    {
        return $user->role === 'admin';
    }
}

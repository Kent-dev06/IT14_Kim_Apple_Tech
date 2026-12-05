<?php

namespace App\Enums;

enum RepairStatus: string
{
    case Pending = 'Pending';
    case Received = 'Received';
    case Diagnosing = 'Diagnosing';
    case AwaitingCustomerApproval = 'Awaiting Customer Approval';
    case PendingParts = 'Pending Parts';
    case InRepair = 'In Repair';
    case ReadyForPickup = 'Ready for Pickup';
    case Completed = 'Completed';

    /**
     * @return list<string>
     */
    public static function activeWorkloadValues(): array
    {
        return [
            self::Received->value,
            self::Diagnosing->value,
            self::AwaitingCustomerApproval->value,
            self::PendingParts->value,
            self::InRepair->value,
        ];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return list<self>
     */
    public static function technicianEditableCases(): array
    {
        return [
            self::Diagnosing,
            self::AwaitingCustomerApproval,
            self::PendingParts,
            self::InRepair,
            self::ReadyForPickup,
        ];
    }

    public function canTransitionTo(self $next, string $role): bool
    {
        if ($this === $next) {
            return true;
        }

        if (in_array($role, ['admin', 'clerk'], true)) {
            return true;
        }

        if ($role !== 'technician') {
            return false;
        }

        return match ($this) {
            self::Pending, self::Received => in_array($next, [self::Diagnosing, self::PendingParts, self::AwaitingCustomerApproval, self::InRepair], true),
            self::Diagnosing => in_array($next, [self::AwaitingCustomerApproval, self::PendingParts, self::InRepair, self::ReadyForPickup], true),
            self::AwaitingCustomerApproval => in_array($next, [self::InRepair, self::PendingParts, self::Diagnosing], true),
            self::PendingParts => in_array($next, [self::InRepair, self::AwaitingCustomerApproval, self::ReadyForPickup], true),
            self::InRepair => in_array($next, [self::PendingParts, self::AwaitingCustomerApproval, self::ReadyForPickup], true),
            self::ReadyForPickup, self::Completed => false,
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
            self::Received => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            self::Diagnosing => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
            self::AwaitingCustomerApproval => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::PendingParts => 'bg-warning-subtle text-dark border border-warning',
            self::InRepair => 'bg-primary text-white',
            self::ReadyForPickup => 'bg-success-subtle text-success-emphasis border border-success-subtle',
            self::Completed => 'bg-success text-white',
        };
    }
}

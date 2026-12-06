<?php

namespace App\Enums;

enum TechnicianSpecialty: string
{
    case Laptop = 'laptop';
    case MobilePhone = 'mobile_phone';
    case All = 'all';

    public function label(): string
    {
        return match ($this) {
            self::Laptop => 'Laptop',
            self::MobilePhone => 'Mobile Phone',
            self::All => 'Laptop & Mobile Phone',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Laptop->value => self::Laptop->label(),
            self::MobilePhone->value => self::MobilePhone->label(),
            self::All->value => self::All->label(),
        ];
    }
}

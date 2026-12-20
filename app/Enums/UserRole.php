<?php

namespace App\Enums;

enum UserRole: string
{
    case Employee = 'employee';
    case Manager = 'manager';

    public function label(): string
    {
        return match ($this) {
            self::Employee => 'Mitarbeiter',
            self::Manager => 'Leitung',
        };
    }
}

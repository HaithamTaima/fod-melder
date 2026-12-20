<?php

namespace App\Enums;

enum ReportType: string
{
    // FOD = Foreign Object Debris, also Fremdkörper auf Rollfeld oder Vorfeld.
    case Fod = 'fod';
    case Damage = 'damage';

    public function label(): string
    {
        return match ($this) {
            self::Fod => 'FOD (Fremdkörper)',
            self::Damage => 'Schaden',
        };
    }
}

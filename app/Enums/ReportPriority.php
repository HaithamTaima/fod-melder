<?php

namespace App\Enums;

enum ReportPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Niedrig',
            self::Medium => 'Mittel',
            self::High => 'Hoch',
        };
    }

    // Gewicht für die Heatmap: dringende Meldungen leuchten stärker.
    public function weight(): float
    {
        return match ($this) {
            self::Low => 0.4,
            self::Medium => 0.7,
            self::High => 1.0,
        };
    }
}

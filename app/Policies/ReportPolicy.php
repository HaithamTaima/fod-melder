<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    // Alle angemeldeten Personen sehen alle Meldungen: FOD betrifft jeden auf dem Vorfeld.
    public function view(User $user, Report $report): bool
    {
        return true;
    }

    // Den Status ändert nur die Leitung.
    public function updateStatus(User $user, Report $report): bool
    {
        return $user->isManager();
    }
}

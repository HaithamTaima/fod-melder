<?php

// Einstellungen für den Flughafen, auf dem gemeldet wird.
// Standard: Flughafen Düsseldorf. Über die .env anpassbar.
return [
    'airport' => env('FOD_AIRPORT_NAME', 'Flughafen Düsseldorf'),
    'center' => [
        'lat' => (float) env('FOD_CENTER_LAT', 51.2895),
        'lng' => (float) env('FOD_CENTER_LNG', 6.7668),
    ],
    'zoom' => (int) env('FOD_ZOOM', 15),

    // Meldungen sind nur innerhalb dieses Bereichs erlaubt (Grad um den Mittelpunkt).
    'radius_deg' => (float) env('FOD_RADIUS_DEG', 0.03),
];

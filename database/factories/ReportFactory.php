<?php

namespace Database\Factories;

use App\Enums\ReportPriority;
use App\Enums\ReportType;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    public function definition(): array
    {
        $center = config('fod.center');

        return [
            'user_id' => User::factory(),
            'type' => fake()->randomElement(ReportType::cases()),
            'priority' => fake()->randomElement(ReportPriority::cases()),
            'latitude' => $center['lat'] + fake()->randomFloat(5, -0.008, 0.008),
            'longitude' => $center['lng'] + fake()->randomFloat(5, -0.015, 0.015),
            'description' => fake()->sentence(10),
        ];
    }
}

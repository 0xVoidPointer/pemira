<?php

namespace Database\Factories;

use App\Models\ElectionPeriod;
use App\Models\ElectionSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ElectionSchedule>
 */
class ElectionScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->subHour();

        return [
            'period_id' => ElectionPeriod::factory(),
            'scope_faculty_code' => strtoupper(fake()->randomLetter()),
            'vote_start_at' => $start,
            'vote_end_at' => $start->copy()->addDay(),
        ];
    }
}

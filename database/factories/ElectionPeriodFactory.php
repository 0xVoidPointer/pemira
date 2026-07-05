<?php

namespace Database\Factories;

use App\Enums\ElectionPeriodStatus;
use App\Models\ElectionPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ElectionPeriod>
 */
class ElectionPeriodFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = fake()->unique()->numberBetween(2020, 2099);

        return [
            'name' => 'Pemira '.$year,
            'year' => $year,
            'theme_config' => [
                'primary_color' => fake()->hexColor(),
                'secondary_color' => fake()->hexColor(),
                'logo_url' => fake()->imageUrl(200, 200, 'logo'),
                'banner_text' => 'Pemilihan Raya Mahasiswa '.$year,
            ],
            'status' => ElectionPeriodStatus::Draft,
            'created_by' => User::factory(),
        ];
    }

    public function aktif(): static
    {
        return $this->state(fn () => ['status' => ElectionPeriodStatus::Voting]);
    }

    public function done(): static
    {
        return $this->state(fn () => ['status' => ElectionPeriodStatus::Done]);
    }
}

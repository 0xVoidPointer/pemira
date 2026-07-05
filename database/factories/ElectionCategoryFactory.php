<?php

namespace Database\Factories;

use App\Enums\ElectionCategoryType;
use App\Models\ElectionCategory;
use App\Models\ElectionPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ElectionCategory>
 */
class ElectionCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(ElectionCategoryType::cases());

        $titles = [
            ElectionCategoryType::President->value => 'Presiden Mahasiswa',
            ElectionCategoryType::Dpm->value => 'Dewan Perwakilan Mahasiswa',
            ElectionCategoryType::FacultyGovernor->value => 'Gubernur Fakultas',
        ];

        return [
            'period_id' => ElectionPeriod::factory(),
            'scope_faculty_code' => $type === ElectionCategoryType::FacultyGovernor
                ? strtoupper(fake()->randomLetter())
                : null,
            'type' => $type,
            'title' => $titles[$type->value],
            'description' => fake()->paragraph(),
            'vote_start_at' => null,
            'vote_end_at' => null,
            'max_winners' => 1,
        ];
    }

    public function president(): static
    {
        return $this->state(fn () => [
            'type' => ElectionCategoryType::President,
            'title' => 'Presiden Mahasiswa',
            'scope_faculty_code' => null,
        ]);
    }

    public function dpm(): static
    {
        return $this->state(fn () => [
            'type' => ElectionCategoryType::Dpm,
            'title' => 'Dewan Perwakilan Mahasiswa',
            'scope_faculty_code' => null,
            'max_winners' => 5,
        ]);
    }

    public function facultyGovernor(?string $facultyCode = null): static
    {
        return $this->state(fn () => [
            'type' => ElectionCategoryType::FacultyGovernor,
            'title' => 'Gubernur Fakultas',
            'scope_faculty_code' => $facultyCode ?? strtoupper(fake()->randomLetter()),
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\CandidateMemberRole;
use App\Models\Candidate;
use App\Models\CandidateMember;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CandidateMember>
 */
class CandidateMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $student = Student::factory()->create();

        return [
            'candidate_id' => Candidate::factory(),
            'student_id' => $student->id,
            'name' => $student->name,
            'nim' => $student->nim,
            'role' => CandidateMemberRole::Individual,
        ];
    }

    public function ketua(): static
    {
        return $this->state(fn () => ['role' => CandidateMemberRole::Ketua]);
    }

    public function wakil(): static
    {
        return $this->state(fn () => ['role' => CandidateMemberRole::Wakil]);
    }
}

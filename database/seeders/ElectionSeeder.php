<?php

namespace Database\Seeders;

use App\Enums\CandidateMemberRole;
use App\Enums\ElectionPeriodStatus;
use App\Models\Candidate;
use App\Models\CandidateMember;
use App\Models\ElectionCategory;
use App\Models\ElectionPeriod;
use App\Models\Faculty;
use App\Models\User;
use App\Models\VoteTally;
use Illuminate\Database\Seeder;

class ElectionSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'superadmin@pemira.test')->first();
        $faculties = Faculty::all();

        $period = ElectionPeriod::factory()->create([
            'name' => 'Pemira 2026',
            'year' => 2026,
            'status' => ElectionPeriodStatus::Voting,
            'created_by' => $admin?->id,
        ]);

        // Create election schedule for this period
        $period->schedule()->create([
            'registration_start_at' => now()->subDays(30),
            'registration_end_at' => now()->subDays(20),
            'verification_start_at' => now()->subDays(19),
            'verification_end_at' => now()->subDays(12),
            'campaign_start_at' => now()->subDays(11),
            'campaign_end_at' => now()->subDays(2),
            'voting_start_at' => now()->subDay(),
            'voting_end_at' => now()->addDays(2),
        ]);

        $presidentCategory = ElectionCategory::factory()
            ->president()
            ->create([
                'period_id' => $period->id,
                'title' => 'Presiden Mahasiswa 2026',
            ]);

        $dpmCategory = ElectionCategory::factory()
            ->dpm()
            ->create([
                'period_id' => $period->id,
                'title' => 'Dewan Perwakilan Mahasiswa 2026',
            ]);

        $this->seedPairCandidates($presidentCategory, $faculties, count: 3);
        $this->seedIndividualCandidates($dpmCategory, $faculties, count: 5);

        foreach ($faculties as $faculty) {
            $facultyCategory = ElectionCategory::factory()
                ->facultyGovernor($faculty->code)
                ->create([
                    'period_id' => $period->id,
                    'title' => "Gubernur {$faculty->code} 2026",
                ]);

            $this->seedPairCandidates($facultyCategory, collect([$faculty]), count: 2);
        }
    }

    private function seedPairCandidates(ElectionCategory $category, $facultyPool, int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $candidate = Candidate::factory()->create([
                'category_id' => $category->id,
                'number' => $i,
            ]);

            $faculty = $facultyPool->random();

            // Generate dummy NIM for ketua and wakil
            $ketuaNim = $this->generateNim($faculty);
            $wakilNim = $this->generateNim($facultyPool->random());

            CandidateMember::factory()->ketua()->create([
                'candidate_id' => $candidate->id,
                'name' => fake('id_ID')->name(),
                'nim' => $ketuaNim,
            ]);

            CandidateMember::factory()->wakil()->create([
                'candidate_id' => $candidate->id,
                'name' => fake('id_ID')->name(),
                'nim' => $wakilNim,
            ]);

            VoteTally::factory()->create([
                'candidate_id' => $candidate->id,
                'vote_count' => fake()->numberBetween(0, 500),
            ]);
        }
    }

    private function seedIndividualCandidates(ElectionCategory $category, $facultyPool, int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $candidate = Candidate::factory()->individual()->create([
                'category_id' => $category->id,
                'number' => $i,
            ]);

            $faculty = $facultyPool->random();
            $nim = $this->generateNim($faculty);

            CandidateMember::factory()->create([
                'candidate_id' => $candidate->id,
                'name' => fake('id_ID')->name(),
                'nim' => $nim,
                'role' => CandidateMemberRole::Individual,
            ]);

            VoteTally::factory()->create([
                'candidate_id' => $candidate->id,
                'vote_count' => fake()->numberBetween(0, 300),
            ]);
        }
    }

    /**
     * Generate a NIM following the pattern: {FACULTY_CODE}{YY}{SEQUENCE}
     */
    private function generateNim(object $faculty): string
    {
        $year = fake()->numberBetween(2018, 2025);
        $seq = fake()->numberBetween(1, 999999);

        return sprintf('%s%02d%06d', strtoupper($faculty->code), $year % 100, $seq);
    }
}

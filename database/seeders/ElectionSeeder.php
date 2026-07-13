<?php

namespace Database\Seeders;

use App\Enums\CandidateMemberRole;
use App\Enums\ElectionPeriodStatus;
use App\Models\Candidate;
use App\Models\CandidateMember;
use App\Models\ElectionCategory;
use App\Models\ElectionPeriod;
use App\Models\User;
use App\Models\VoteTally;
use Illuminate\Database\Seeder;

class ElectionSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'superadmin@pemira.test')->first();
        $period = ElectionPeriod::updateOrCreate(
            ['year' => 2026],
            [
                'name' => 'Pemira 2026',
                'theme_config' => [
                    'primary_color' => '#2563eb',
                    'secondary_color' => '#1e40af',
                    'logo_url' => null,
                    'banner_text' => 'Pemilihan Raya Mahasiswa 2026',
                ],
                'status' => ElectionPeriodStatus::Voting,
                'created_by' => $admin?->id,
            ],
        );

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

        $this->seedPairCandidates($presidentCategory, count: 3);
        $this->seedIndividualCandidates($dpmCategory, count: 5);
    }

    private function seedPairCandidates(ElectionCategory $category, int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $candidate = Candidate::factory()->create([
                'category_id' => $category->id,
                'number' => $i,
            ]);

            CandidateMember::factory()->ketua()->create([
                'candidate_id' => $candidate->id,
            ]);

            CandidateMember::factory()->wakil()->create([
                'candidate_id' => $candidate->id,
            ]);

            VoteTally::factory()->create([
                'candidate_id' => $candidate->id,
                'vote_count' => fake()->numberBetween(0, 500),
            ]);
        }
    }

    private function seedIndividualCandidates(ElectionCategory $category, int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $candidate = Candidate::factory()->individual()->create([
                'category_id' => $category->id,
                'number' => $i,
            ]);

            CandidateMember::factory()->create([
                'candidate_id' => $candidate->id,
                'role' => CandidateMemberRole::Individual,
            ]);

            VoteTally::factory()->create([
                'candidate_id' => $candidate->id,
                'vote_count' => fake()->numberBetween(0, 300),
            ]);
        }
    }
}

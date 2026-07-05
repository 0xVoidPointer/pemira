<?php

namespace App\Console\Commands;

use App\Enums\CandidateMemberRole;
use App\Enums\ElectionCategoryType;
use App\Enums\ElectionPeriodStatus;
use App\Models\Ballot;
use App\Models\Candidate;
use App\Models\CandidateMember;
use App\Models\ElectionCategory;
use App\Models\ElectionPeriod;
use App\Models\ElectionSchedule;
use App\Models\Faculty;
use App\Models\VoteTally;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PopulateElectionData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:populate-election-data
                            {--voters=2000 : Number of voter NIMs to generate for testing}
                            {--votes=0 : Number of pre-populated votes to seed}
                            {--file=tests/k6/voters.json : Output JSON path for voter credentials}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Populate election data and generate voter NIM list for k6 load testing (no DB persistence)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // 1. Ensure faculties exist
        if (Faculty::count() === 0) {
            $this->info('Seeding default faculties...');
            $facultiesData = [
                ['code' => 'E', 'name' => 'Fakultas Teknik', 'is_active' => true],
                ['code' => 'B', 'name' => 'Fakultas Ekonomi dan Bisnis', 'is_active' => true],
                ['code' => 'D', 'name' => 'Fakultas Kesehatan', 'is_active' => true],
                ['code' => 'K', 'name' => 'Fakultas Kedokteran', 'is_active' => true],
                ['code' => 'A', 'name' => 'Fakultas Ilmu Komputer', 'is_active' => true],
            ];
            foreach ($facultiesData as $data) {
                Faculty::factory()->create($data);
            }
        }

        $faculties = Faculty::all();

        // 2. Fetch or create active period
        $activePeriod = ElectionPeriod::where('status', ElectionPeriodStatus::Voting)->first();

        if ($activePeriod === null) {
            $this->info('No active voting period found. Creating one...');
            $activePeriod = ElectionPeriod::create([
                'name' => 'Pemira 2026',
                'year' => 2026,
                'status' => ElectionPeriodStatus::Voting,
                'theme_config' => [
                    'primary_color' => '#4F46E5',
                    'secondary_color' => '#10B981',
                    'logo_url' => 'https://via.placeholder.com/200',
                    'banner_text' => 'Pemilihan Raya Mahasiswa 2026',
                ],
            ]);
        }

        // 3. Ensure schedules exist for all faculties
        foreach ($faculties as $faculty) {
            $scheduleExists = ElectionSchedule::where('period_id', $activePeriod->id)
                ->where('scope_faculty_id', $faculty->id)
                ->exists();

            if (! $scheduleExists) {
                ElectionSchedule::create([
                    'period_id' => $activePeriod->id,
                    'scope_faculty_id' => $faculty->id,
                    'vote_start_at' => now()->subDays(2),
                    'vote_end_at' => now()->addDays(5),
                ]);
            }
        }

        // 4. Ensure categories and candidates exist
        $presidentCategory = ElectionCategory::firstOrCreate(
            ['period_id' => $activePeriod->id, 'type' => ElectionCategoryType::President],
            ['title' => 'Presiden Mahasiswa 2026', 'max_winners' => 1]
        );

        $dpmCategory = ElectionCategory::firstOrCreate(
            ['period_id' => $activePeriod->id, 'type' => ElectionCategoryType::Dpm],
            ['title' => 'Dewan Perwakilan Mahasiswa 2026', 'max_winners' => 5]
        );

        if (Candidate::where('category_id', $presidentCategory->id)->count() === 0) {
            $this->info('Seeding candidates for President...');
            $this->seedPairCandidates($presidentCategory, $faculties, 3);
        }

        if (Candidate::where('category_id', $dpmCategory->id)->count() === 0) {
            $this->info('Seeding candidates for DPM...');
            $this->seedIndividualCandidates($dpmCategory, $faculties, 5);
        }

        foreach ($faculties as $faculty) {
            $facultyCategory = ElectionCategory::firstOrCreate(
                [
                    'period_id' => $activePeriod->id,
                    'type' => ElectionCategoryType::FacultyGovernor,
                    'scope_faculty_id' => $faculty->id,
                ],
                ['title' => "Gubernur {$faculty->code} 2026", 'max_winners' => 1]
            );

            if (Candidate::where('category_id', $facultyCategory->id)->count() === 0) {
                $this->info("Seeding candidates for Governor of {$faculty->code}...");
                $this->seedPairCandidates($facultyCategory, collect([$faculty]), 2);
            }
        }

        // 5. Generate voter NIMs (no DB persistence)
        $votersCount = (int) $this->option('voters');
        $votesCount = (int) $this->option('votes');

        if ($votesCount > $votersCount) {
            $this->error('Cannot pre-populate more votes than the number of generated voters.');

            return 1;
        }

        $this->info("Generating {$votersCount} unique voter NIMs (no DB storage)...");

        $votersData = [];
        $facultySequences = [];

        foreach ($faculties as $faculty) {
            $facultySequences[$faculty->id] = 0;
        }

        for ($i = 0; $i < $votersCount; $i++) {
            $faculty = $faculties->random();
            $facultySequences[$faculty->id]++;
            $seq = $facultySequences[$faculty->id];

            $year = fake()->numberBetween(2018, 2025);
            $nim = sprintf('%s%02d%06d', strtoupper($faculty->code), $year % 100, $seq);
            $fullName = fake('id_ID')->name();

            $votersData[] = [
                'nim' => $nim,
                'full_name' => $fullName,
                'faculty_id' => $faculty->id,
                'faculty_code' => $faculty->code,
            ];
        }

        // 6. Optionally pre-populate votes using generated NIMs
        $unvotedVoters = [];

        if ($votesCount > 0) {
            $this->info("Pre-populating {$votesCount} votes using generated NIMs...");

            $shuffled = collect($votersData)->shuffle();
            $toVote = $shuffled->take($votesCount);
            $unvotedVoters = $shuffled->skip($votesCount)->values()->all();

            $bar = $this->output->createProgressBar($toVote->count());
            $bar->start();

            foreach ($toVote as $voterData) {
                $categories = ElectionCategory::where('period_id', $activePeriod->id)
                    ->forFaculty($voterData['faculty_id'])
                    ->get();

                // Distribute votes randomly over the last 24 hours for realistic charts
                $votedAt = now()->subMinutes(rand(0, 1440));

                $votes = [];
                foreach ($categories as $category) {
                    $candidate = Candidate::where('category_id', $category->id)->inRandomOrder()->first();
                    if ($candidate !== null) {
                        $votes[] = [
                            'category_id' => $category->id,
                            'candidate_id' => $candidate->id,
                        ];
                    }
                }

                DB::transaction(function () use ($votes, $voterData, $votedAt): void {
                    foreach ($votes as $vote) {
                        Ballot::create([
                            'category_id' => $vote['category_id'],
                            'voter_nim' => $voterData['nim'],
                            'ip_address' => fake()->ipv4(),
                            'user_agent' => fake()->userAgent(),
                            'voted_at' => $votedAt,
                        ]);

                        $tally = VoteTally::firstOrCreate(
                            ['candidate_id' => $vote['candidate_id']],
                            ['vote_count' => 0, 'last_updated' => $votedAt]
                        );
                        $tally->increment('vote_count', 1, ['last_updated' => $votedAt]);
                    }
                });

                $bar->advance();
            }

            $bar->finish();
            $this->newLine();
            $this->info("Successfully pre-populated {$votesCount} votes.");
        } else {
            $unvotedVoters = $votersData;
        }

        // 7. Write voter credentials to JSON file for k6
        $file = $this->option('file');
        $dir = dirname($file);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($file, json_encode($unvotedVoters, JSON_PRETTY_PRINT));
        $this->info('Saved '.count($unvotedVoters)." unvoted voter credentials to {$file} for k6 load testing.");

        return 0;
    }

    /**
     * Seed candidates in pairs.
     *
     * @param  Collection|array  $facultyPool
     */
    private function seedPairCandidates(ElectionCategory $category, $facultyPool, int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $candidate = Candidate::factory()->create([
                'category_id' => $category->id,
                'number' => $i,
            ]);

            $faculty = $facultyPool->random();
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
                'vote_count' => 0,
            ]);
        }
    }

    /**
     * Seed individual candidates.
     *
     * @param  Collection|array  $facultyPool
     */
    private function seedIndividualCandidates(ElectionCategory $category, $facultyPool, int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $candidate = Candidate::factory()->individual()->create([
                'category_id' => $category->id,
                'number' => $i,
            ]);

            $nim = $this->generateNim($facultyPool->random());

            CandidateMember::factory()->create([
                'candidate_id' => $candidate->id,
                'name' => fake('id_ID')->name(),
                'nim' => $nim,
                'role' => CandidateMemberRole::Individual,
            ]);

            VoteTally::factory()->create([
                'candidate_id' => $candidate->id,
                'vote_count' => 0,
            ]);
        }
    }

    /**
     * Generate a NIM following the pattern: {FACULTY_CODE}{YY}{SEQUENCE}
     */
    private function generateNim(Faculty $faculty): string
    {
        $year = fake()->numberBetween(2018, 2025);
        $seq = fake()->numberBetween(1, 999999);

        return sprintf('%s%02d%06d', strtoupper($faculty->code), $year % 100, $seq);
    }
}

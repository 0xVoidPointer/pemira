<?php

namespace App\Actions\Election;

use App\DataTransferObjects\AuthenticatedVoter;
use App\Helpers\StudentActivityHelper;
use App\Models\Ballot;
use App\Models\Candidate;
use App\Models\ElectionCategory;
use App\Models\ElectionPeriod;
use App\Models\ElectionSchedule;
use App\Models\VoteTally;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CastBallotsAction
{
    /**
     * Persist ballots for a voter within an active election period.
     *
     * @param  array{votes: array<int, array{category_id: string, candidate_id: string}>}  $validated
     */
    public function execute(
        AuthenticatedVoter $voter,
        ElectionPeriod $activePeriod,
        array $validated,
        Request $request,
    ): void {
        $this->ensureScheduleOpen($voter, $activePeriod);

        $eligibleCategoryIds = ElectionCategory::query()
            ->where('period_id', $activePeriod->id)
            ->forFaculty($voter->facultyCode)
            ->pluck('id');

        if ($eligibleCategoryIds->count() !== count($validated['votes'])) {
            throw new BadRequestHttpException('invalid votes count');
        }

        $submittedCategoryIds = collect($validated['votes'])->pluck('category_id');

        if ($submittedCategoryIds->unique()->count() !== $submittedCategoryIds->count()) {
            throw new BadRequestHttpException('duplicate category in votes');
        }

        if ($submittedCategoryIds->diff($eligibleCategoryIds)->isNotEmpty()) {
            throw new BadRequestHttpException('there is invalid category id');
        }

        $candidateIds = collect($validated['votes'])->pluck('candidate_id');

        $validCandidateMap = Candidate::query()
            ->whereIn('id', $candidateIds)
            ->whereIn('category_id', $eligibleCategoryIds)
            ->pluck('category_id', 'id');

        foreach ($validated['votes'] as $vote) {
            if ($validCandidateMap->get($vote['candidate_id']) !== $vote['category_id']) {
                throw new BadRequestHttpException('there is invalid candidate id');
            }
        }

        DB::transaction(function () use ($validated, $voter, $request) {
            foreach ($validated['votes'] as $vote) {
                try {
                    Ballot::create([
                        'category_id' => $vote['category_id'],
                        'voter_nim' => $voter->nim,
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                    ]);
                } catch (QueryException $e) {
                    if ($e->getCode() === '23000') {
                        throw new ConflictHttpException('already voted in this category');
                    }

                    throw $e;
                }

                $tally = VoteTally::query()->firstOrCreate(
                    ['candidate_id' => $vote['candidate_id']],
                    ['vote_count' => 0, 'last_updated' => now()],
                );

                $tally->increment('vote_count', 1, ['last_updated' => now()]);
            }
        });

        StudentActivityHelper::log(
            $voter->nim,
            'VOTE',
            $voter->name,
            $voter->facultyCode,
            $activePeriod->id,
            ['votes' => collect($validated['votes'])->pluck('category_id', 'candidate_id')->all()],
        );
    }

    private function ensureScheduleOpen(AuthenticatedVoter $voter, ElectionPeriod $activePeriod): void
    {
        $scheduleOpen = ElectionSchedule::query()
            ->where('period_id', $activePeriod->id)
            ->where('scope_faculty_code', $voter->facultyCode)
            ->where('vote_start_at', '<=', now())
            ->where('vote_end_at', '>=', now())
            ->exists();

        if (! $scheduleOpen) {
            throw new ConflictHttpException('voting is not open for your faculty');
        }
    }
}

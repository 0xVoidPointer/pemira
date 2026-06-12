<?php

namespace App\Http\Controllers\Api;

use App\Actions\Election\CastBallotsAction;
use App\Enums\ElectionCategoryType;
use App\Models\Ballot;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Election\VoteRequest;
use App\Models\Candidate;
use App\Models\ElectionCategory;
use App\Models\ElectionPeriod;
use App\Models\ElectionSchedule;
use App\Models\Student;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ElectionController extends Controller
{
    public function activePeriod(): JsonResponse
    {
        return response()->json($this->getActivePeriod());
    }

    public function activePeriodCategories(Request $request): JsonResponse
    {
        $activePeriod = $this->getActivePeriod();

        $student = $this->authenticatedStudent();

        $builder = ElectionCategory::query()
            ->where('period_id', $activePeriod->id);

        if ($student !== null) {
            $builder->forFaculty($student->faculty_id);
        }

        $builder->when(
            $request->filled('type'),
            fn (Builder $query) => $query->where('type', $request->string('type')->toString()),
        );

        $builder->orderByRaw("
            CASE election_categories.type
                WHEN '".ElectionCategoryType::President->value."' THEN 1
                WHEN '".ElectionCategoryType::Dpm->value."' THEN 2
                WHEN '".ElectionCategoryType::FacultyGovernor->value."' THEN 3
                ELSE 99
            END ASC
        ");

        $facultyId = $student?->faculty_id ?? 'guest';
        $type = $request->filled('type') ? $request->string('type')->toString() : 'all';
        $cacheKey = "api:period:{$activePeriod->id}:faculty:{$facultyId}:categories:type:{$type}";

        return response()->json(Cache::remember($cacheKey, 300, fn () => $builder->get()));
    }

    public function activePeriodCandidates(string $type): JsonResponse
    {
        if (ElectionCategoryType::fromRoutes($type) === null)
            throw new NotFoundHttpException('election category not found');

        $activePeriod = $this->getActivePeriod();

        $student = $this->authenticatedStudent(required: true);

        $categoryType = match (strtolower($type)) {
            'president' => ElectionCategoryType::President,
            'dpm' => ElectionCategoryType::Dpm,
            'faculty' => ElectionCategoryType::FacultyGovernor,
            default => throw new NotFoundHttpException('election category not found'),
        };

        $category = ElectionCategory::query()
            ->where('period_id', $activePeriod->id)
            ->where('type', $categoryType)
            ->when(
                $categoryType === ElectionCategoryType::FacultyGovernor,
                fn (Builder $query) => $query->forFaculty($student->faculty_id),
            )
            ->first();

        if (! $category) {
            throw new NotFoundHttpException('election category not found');
        }

        $cacheKey = "api:period:{$activePeriod->id}:faculty:{$student->faculty_id}:candidates:type:{$categoryType->value}";

        $candidates = Cache::remember($cacheKey, 300, function () use ($category) {
            $candidates = Candidate::with('members')
                ->where('category_id', $category->id)
                ->get();

            $nonEmptyBox = $candidates->where('is_empty_box', false);

            if ($nonEmptyBox->count() !== 1) {
                return $nonEmptyBox->values();
            }

            return $candidates;
        });

        return response()->json($candidates);
    }

    public function activePeriodCandidatesVotes(VoteRequest $request, CastBallotsAction $castBallots): JsonResponse
    {
        $student = $this->authenticatedStudent(required: true);

        if (! $student->is_eligible) {
            throw new ConflictHttpException('student is not eligible to vote');
        }

        $activePeriod = $this->getActivePeriod();

        $hasVoted = Ballot::query()
            ->where('student_id', $student->id)
            ->whereHas('category', fn (Builder $query) => $query->where('period_id', $activePeriod->id))
            ->exists();

        if ($hasVoted)
            throw new ConflictHttpException('student has already voted in this election period');

        $castBallots->execute($student, $activePeriod, $request->validated(), $request);

        return response()->json(['message' => 'success']);
    }

    public function activePeriodSchedule(): JsonResponse
    {
        $activePeriod = $this->getActivePeriod();

        $student = $this->authenticatedStudent(required: true);

        $cacheKey = "api:period:{$activePeriod->id}:faculty:{$student->faculty_id}:schedule";

        $schedule = Cache::remember($cacheKey, 60, fn () => ElectionSchedule::query()
            ->where('period_id', $activePeriod->id)
            ->where('scope_faculty_id', $student->faculty_id)
            ->first());

        if (! $schedule) {
            throw new NotFoundHttpException('no schedule found for your faculty');
        }

        return response()->json($schedule);
    }

    public function getActivePeriod(): ElectionPeriod
    {
        $activePeriod = Cache::remember(
            'api:active_period',
            60,
            fn () => ElectionPeriod::query()->scopes(['voting'])->first(),
        );

        if (! $activePeriod) {
            throw new ConflictHttpException('no active election period');
        }

        return $activePeriod;
    }

    private function authenticatedStudent(bool $required = false): ?Student
    {
        $claims = auth()->guard('api')->payload(false);

        if (! $claims) {
            if ($required) {
                throw new AuthenticationException;
            }

            return null;
        }

        if ($claims->get('role') !== UserRole::Mahasiswa->value) {
            throw new AuthenticationException;
        }

        $student = Student::query()->find($claims->get('sub'));

        if (! $student) {
            throw new AuthenticationException;
        }

        return $student;
    }
}

<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StudentLoginRequest;
use App\Models\Ballot;
use App\Models\ElectionPeriod;
use App\Models\Student;
use App\Services\SiadinApiService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class StudentAuthController extends Controller
{
    public function __construct(private SiadinApiService $siadinApi) {}

    /**
     * Authenticate a student via SIADIN webservice and issue a JWT via HttpOnly cookie.
     */
    public function login(StudentLoginRequest $request): JsonResponse
    {
        $identifier = $request->string('identifier')->toString();
        $password = $request->string('password')->toString();

        $siadinResult = $this->siadinApi->login($identifier, $password);

        if (! $siadinResult['success']) {
            $error = $siadinResult['error'] ?? 'Invalid credentials';

            // Differentiate service unavailable from bad credentials
            if (str_contains($error, 'unavailable') || str_contains($error, 'service error')) {
                return response()->json(['error' => $error], 503);
            }

            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        // Find or create local student record using NIM
        $student = Student::query()
            ->where('nim', $identifier)
            ->first();

        // If student not found locally, sync from SIADIN profile
        if (! $student) {
            $student = $this->syncStudentFromSiadin($identifier);

            if (! $student) {
                return response()->json(['error' => 'Student record not found'], 404);
            }
        }

        if (! $student->is_eligible) {
            return response()->json(['error' => 'Student is not eligible to vote'], 403);
        }

        $activePeriod = ElectionPeriod::query()->scopes(['voting'])->first();

        if (! $activePeriod) {
            throw new ConflictHttpException("tidak ada periode aktif");
        }

        $hasVoted = Ballot::query()
            ->where('student_id', $student->id)
            ->whereHas('category', fn (Builder $query) => $query->where('period_id', $activePeriod->id))
            ->exists();

        if ($hasVoted) {
            return response()->json(['error' => 'Student has already voted'], 403);
        }

        $token = auth('api')->login($student);

        return response()
            ->json(['message' => 'Authenticated'])
            ->withCookie($this->makeAuthCookie($token));
    }

    /**
     * Attempt to sync student data from SIADIN mini profile into local database.
     */
    private function syncStudentFromSiadin(string $nim): ?Student
    {
        $profileResult = $this->siadinApi->getMiniProfile($nim);

        if (! $profileResult['success'] || empty($profileResult['data'])) {
            return null;
        }

        $profile = $profileResult['data'];

        // Only create if we have minimum required data
        if (empty($profile['nama']) || empty($profile['nim'])) {
            return null;
        }

        return Student::create([
            'nim' => $profile['nim'] ?? $nim,
            'full_name' => $profile['nama'],
            'email' => $profile['email'] ?? "{$nim}@students.dinus.ac.id",
            'password' => '', // No local password needed; auth is via SIADIN
            'is_eligible' => true,
            'enrollment_year' => (int) ('20' . substr($nim, 1, 2)),
            'faculty_id' => $this->resolveFacultyId($profile),
        ]);
    }

    /**
     * Resolve the faculty ID from SIADIN profile data.
     */
    private function resolveFacultyId(array $profile): ?string
    {
        if (! empty($profile['fakultas'])) {
            $faculty = \App\Models\Faculty::query()
                ->where('name', 'LIKE', "%{$profile['fakultas']}%")
                ->first();

            return $faculty?->id;
        }

        return null;
    }

    /**
     * Invalidate the current student token and clear the auth cookie.
     */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        $cookie = Cookie::create('jwt_token')
            ->withValue('')
            ->withExpires(time() - 3600)
            ->withPath('/api')
            ->withSecure(app()->isProduction())
            ->withHttpOnly(true)
            ->withSameSite('None');

        return response()->json(['message' => 'Logged out'])->withCookie($cookie);
    }

    /**
     * Create the HttpOnly auth cookie containing the JWT.
     */
    private function makeAuthCookie(string $token): Cookie
    {
        $ttlMinutes = (int)config('jwt.ttl', 60);

        return Cookie::create('jwt_token')
            ->withValue($token)
            ->withExpires(time() + ($ttlMinutes * 60))
            ->withPath('/api')
            ->withSecure(app()->isProduction())
            ->withHttpOnly()
            ->withSameSite('None');
    }
}

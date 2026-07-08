<?php

namespace App\Http\Controllers\Api\Auth;

use App\Helpers\StudentActivityHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StudentLoginRequest;
use App\Models\Ballot;
use App\Models\ElectionPeriod;
use App\Models\Faculty;
use App\Models\Student;
use App\Services\SiadinApiService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tymon\JWTAuth\Facades\JWTAuth;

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

            StudentActivityHelper::log($identifier, 'LOGIN_FAILED', meta: ['reason' => $error]);

            if (str_contains($error, 'unavailable') || str_contains($error, 'service error')) {
                return response()->json(['error' => $error], 503);
            }

            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        // Fetch mini profile from SIADIN
        $profileResult = $this->siadinApi->getMiniProfile($identifier);

        if (! $profileResult['success'] || empty($profileResult['data'])) {
            return response()->json(['error' => 'Failed to retrieve student profile'], 500);
        }

        $profile = $profileResult['data'];

        // Extract student data
        $nim = $profile['data']['nim'] ?? $identifier;
        $name = $profile['data']['nama'] ?? 'Unknown';
        $facultyCode = explode('.', $nim)[0][0] ?? null;

        if (! $facultyCode) {
            return response()->json(['error' => 'Faculty information not available'], 400);
        }

        // Lookup faculty by code from API
        $faculty = Faculty::find($facultyCode);

        if (! $faculty) {
            Log::warning('Faculty not found for code from SIADIN', ['faculty_code' => $facultyCode, 'nim' => $nim]);

            return response()->json(['error' => 'Faculty not recognized'], 400);
        }

        // Check if there's an active voting period
        $activePeriod = ElectionPeriod::query()->scopes(['voting'])->first();

        if (! $activePeriod) {
            throw new ConflictHttpException('tidak ada periode aktif');
        }

        // Check if already voted
        $hasVoted = Ballot::query()
            ->where('voter_nim', $nim)
            ->whereHas('category', fn (Builder $query) => $query->where('period_id', $activePeriod->id))
            ->exists();

        if ($hasVoted) {
            StudentActivityHelper::log($nim, 'LOGIN_FAILED', $name, $facultyCode, meta: ['reason' => 'already_voted']);

            return response()->json(['error' => 'Student has already voted'], 403);
        }

        // Build custom JWT claims (stateless auth, no DB model)
        $customClaims = [
            'nim' => $nim,
            'name' => $name,
            'faculty_code' => $facultyCode,
            'role' => 'mahasiswa',
        ];

        $student = new Student($customClaims);

        $token = JWTAuth::claims($customClaims)->fromUser($student);

        StudentActivityHelper::log($nim, 'LOGIN', $name, $facultyCode, $activePeriod->id);

        return response()
            ->json([
                'nim' => $nim,
                'name' => $name,
                'faculty_code' => $facultyCode,
                'faculty_name' => $faculty->name,
            ])
            ->withCookie($this->makeAuthCookie($token));
    }

    /**
     * Invalidate the current student token and clear the auth cookie.
     */
    public function logout(): JsonResponse
    {
        $claims = auth('api')->payload(false);

        if ($claims) {
            StudentActivityHelper::log(
                $claims->get('nim'),
                'LOGOUT',
                $claims->get('name'),
                $claims->get('faculty_code'),
            );
        }

        auth('api')->logout();

        $cookie = Cookie::create('jwt_token')
            ->withValue('')
            ->withExpires(time() - 3600)
            ->withPath('/')
            ->withSecure(true)
            ->withHttpOnly(true)
            ->withSameSite('Lax');

        return response()->json(['message' => 'Logged out'])->withCookie($cookie);
    }

    /**
     * Create the HttpOnly auth cookie containing the JWT.
     */
    private function makeAuthCookie(string $token): Cookie
    {
        $ttlMinutes = (int) config('jwt.ttl', 60);

        return Cookie::create('jwt_token')
            ->withValue($token)
            ->withExpires(time() + ($ttlMinutes * 60))
            ->withPath('/')
            ->withSecure(true)
            ->withHttpOnly()
            ->withSameSite('Lax');
    }
}

<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StudentLoginRequest;
use App\Models\Ballot;
use App\Models\ElectionPeriod;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class StudentAuthController extends Controller
{
    /**
     * Authenticate a student (by email or NIM) and issue a JWT via HttpOnly cookie.
     */
    public function login(StudentLoginRequest $request): JsonResponse
    {
        $identifier = $request->string('identifier')->toString();
        $password = $request->string('password')->toString();

        $student = Student::query()
            ->where(function ($query) use ($identifier) {
                $query->where('email', $identifier)
                    ->orWhere('nim', $identifier);
            })
            ->first();

        if (!$student || !Hash::check($password, $student->password)) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        if (!$student->is_eligible) {
            return response()->json(['error' => 'Student is not eligible to vote'], 403);
        }

        $activePeriod = ElectionPeriod::query()->scopes(['voting'])->first();

        if (!$activePeriod) throw new ConflictHttpException("tidak ada periode aktif");

        $hasVoted = Ballot::query()
            ->where('student_id', $student->id)
            ->whereHas('category', fn(Builder $query) => $query->where('period_id', $activePeriod->id))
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

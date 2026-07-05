<?php

namespace App\Auth;

use App\Enums\UserRole;
use App\Models\Student;
use App\Services\SiadinApiService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;

class SiadinStudentProvider implements UserProvider
{
    private SiadinApiService $siadinApi;

    public function __construct()
    {
        $this->siadinApi = new SiadinApiService();
    }

    /**
     * @inheritDoc
     */
    public function retrieveById($identifier): Student|Authenticatable|null
    {
        $userData = $this->siadinApi->getMiniProfile($identifier);
        $facultyCode = explode('.', $userData['data']['data']['nim'])[0][0] ?? null;

        $student = [
            'nim' => $userData['data']['data']['nim'],
            'name' => $userData['data']['data']['nama'],
            'faculty_code' => $facultyCode,
            'role' => UserRole::Mahasiswa->value,
        ];

        return $userData ? new Student($student) : null;
    }

    /**
     * @inheritDoc
     */
    public function retrieveByToken($identifier, #[\SensitiveParameter] $token): ?Authenticatable
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function updateRememberToken(Authenticatable $user, #[\SensitiveParameter] $token)
    {

    }

    /**
     * @inheritDoc
     */
    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?Authenticatable
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function validateCredentials(Authenticatable $user, #[\SensitiveParameter] array $credentials): bool
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false)
    {

    }
}

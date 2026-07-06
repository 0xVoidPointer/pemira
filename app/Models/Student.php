<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tymon\JWTAuth\Contracts\JWTSubject;

class Student implements JWTSubject
{
    protected array $attributes;

    /**
     * @param array $attributes
     */
    public function __construct(array $attributes)
    {
        $this->attributes = $attributes;
    }

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     */
    public function getJWTIdentifier(): mixed
    {
        return $this->attributes['nim'];
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array<string, mixed>
     */
    public function getJWTCustomClaims(): array
    {
        return [
            'role' => UserRole::Mahasiswa->value,
        ];
    }

    public function getAuthIdentifier(): string
    {
        return $this->attributes['nim'];
    }

    public function __get($key)
    {
        return $this->attributes[$key] ?? null;
    }

    /**
     * Faculty this student belongs to.
     *
     * @return BelongsTo<Faculty, $this>
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * Candidate memberships of this student.
     *
     * @return HasMany<CandidateMember, $this>
     */
    public function candidateMemberships(): HasMany
    {
        return $this->hasMany(CandidateMember::class);
    }

    /**
     * Ballots cast by this student.
     *
     * @return HasMany<Ballot, $this>
     */
    public function ballots(): HasMany
    {
        return $this->hasMany(Ballot::class);
    }
}

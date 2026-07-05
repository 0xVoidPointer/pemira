<?php

namespace App\DataTransferObjects;

/**
 * Represents an authenticated voter extracted from JWT claims.
 * No database backing — data originates from SIADIN webservice.
 */
final readonly class AuthenticatedVoter
{
    public function __construct(
        public string $nim,
        public string $name,
        public string $facultyCode,
        public string $facultyId,
    ) {}

    /**
     * Build from JWT custom claims.
     *
     * @param  array<string, mixed>  $claims
     */
    public static function fromJwtClaims(array $claims): self
    {
        return new self(
            nim: $claims['nim'],
            name: $claims['name'],
            facultyCode: $claims['faculty_code'],
            facultyId: $claims['faculty_id'],
        );
    }
}

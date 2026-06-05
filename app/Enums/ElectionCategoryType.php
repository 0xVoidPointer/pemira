<?php

namespace App\Enums;

enum ElectionCategoryType: string
{
    case President = 'PRESIDENT';
    case Dpm = 'DPM';
    case FacultyGovernor = 'FACULTY_GOVERNOR';

    public static function fromRoutes(string $type): ?self
    {
        return match ($type) {
            'president' => self::President,
            'dpm' => self::Dpm,
            'faculty' => self::FacultyGovernor,
            default => null,
        };
    }
}

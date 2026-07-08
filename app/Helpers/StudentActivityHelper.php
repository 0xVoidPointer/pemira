<?php

namespace App\Helpers;

use App\Models\StudentActivityLog;
use Illuminate\Support\Facades\Request;

class StudentActivityHelper
{
    public static function log(
        string $nim,
        string $eventType,
        ?string $name = null,
        ?string $facultyCode = null,
        ?string $periodId = null,
        ?array $meta = null,
    ): StudentActivityLog {
        return StudentActivityLog::create([
            'nim' => $nim,
            'name' => $name,
            'faculty_code' => $facultyCode,
            'event_type' => $eventType,
            'period_id' => $periodId,
            'meta' => $meta,
            'ip_address' => Request::ip() ?? '0.0.0.0',
            'user_agent' => Request::userAgent(),
        ]);
    }
}

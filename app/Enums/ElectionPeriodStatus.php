<?php

namespace App\Enums;

enum ElectionPeriodStatus: string
{
    case Draft = 'DRAFT';
    case Aktif = 'AKTIF';
    case Done = 'DONE';
}

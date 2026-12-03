<?php

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\EnumValues;

enum TimeWindow: string
{
    use EnumValues;
    case DAY = 'day';
    case WEEK = 'week';
}

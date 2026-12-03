<?php

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\EnumValues;

enum StreamType: string
{
    use EnumValues;

    case RENT = 'rent';
    case BUY = 'buy';
    case FLATRATE = 'flatrate';
    case FREE = 'free';
    case ADS = 'ads';
    case ADDON = 'addon';
}

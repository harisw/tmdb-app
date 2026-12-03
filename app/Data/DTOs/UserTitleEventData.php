<?php

namespace App\Data\DTOs;

use App\Domain\Enums\TitleEventType;
use Spatie\LaravelData\Data;

class UserTitleEventData extends Data
{
    public function __construct(
        public readonly int $title_id,
        public readonly TitleEventType $type,
        public readonly ?float $value,
    ) {}
}

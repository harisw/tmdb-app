<?php

namespace App\Data\DTOs;

use Spatie\LaravelData\Data;

class SearchFiltersData extends Data
{
    public function __construct(
        public readonly ?string $q = null,
        public readonly ?string $lang = null,
        public readonly ?string $gen = null,
        public readonly ?string $tag = null,
    ) {}
}

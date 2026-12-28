<?php

namespace App\Data\DTOs;

use Spatie\LaravelData\Data;

class SearchFiltersData extends Data
{
    /**
     * @param  list<string>  $lang
     * @param  list<string>  $gen
     * @param  list<string>  $tag
     */
    public function __construct(
        public readonly ?string $q = null,
        public readonly array $lang = [],
        public readonly array $gen = [],
        public readonly array $tag = [],
    ) {}
}

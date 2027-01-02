<?php

namespace App\Data\DTOs\TmdbApi;

use App\Services\Ingestion\NameSlugger;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Data;

class TmdbProductionCompanyData extends Data
{
    #[Computed]
    public readonly string $slug;

    public function __construct(
        public readonly string $name
    ) {
        $this->slug = NameSlugger::slug($this->name);
    }
}

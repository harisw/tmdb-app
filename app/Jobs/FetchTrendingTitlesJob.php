<?php

namespace App\Jobs;

use App\Domain\Enums\TimeWindow;
use App\Domain\Enums\TitleType;
use App\Services\Ingestion\TmdbApiService;

class FetchTrendingTitlesJob extends FetchTitlesJob
{
    public function __construct(
        private readonly TimeWindow $timeWindow,
        TitleType $titleType,
        int $limit = 100,
        int $maxPages = 100,
    ) {
        parent::__construct($titleType, $limit, $maxPages);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function fetchPage(TmdbApiService $tmdbService, int $page): ?array
    {
        return $tmdbService->getTrendings($this->titleType, $this->timeWindow, $page);
    }
}

<?php

namespace App\Data\DTOs\Search;

use Illuminate\Support\Collection;

readonly class RankingScore
{
    public function __construct(
        public float $recall,
        public float $reciprocalRank,
    ) {}

    /**
     * @param  Collection<int, string>  $ranked
     * @param  list<string>  $relevant
     */
    public static function of(Collection $ranked, array $relevant): self
    {
        $hits = $ranked->values()->intersect($relevant);
        $firstHit = $hits->keys()->first();

        return new self(
            recall: (float) ($hits->count() / count($relevant)),
            reciprocalRank: $firstHit === null ? 0.0 : 1 / ($firstHit + 1),
        );
    }
}

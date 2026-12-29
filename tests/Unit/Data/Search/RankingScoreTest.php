<?php

namespace Tests\Unit\Data\Search;

use App\Data\DTOs\Search\RankingScore;
use PHPUnit\Framework\TestCase;

class RankingScoreTest extends TestCase
{
    public function test_scores_recall_and_the_first_relevant_rank(): void
    {
        $score = RankingScore::of(collect(['up', 'coco', 'soul']), ['coco', 'soul', 'luca', 'onward']);

        $this->assertSame(0.5, $score->recall);
        $this->assertSame(0.5, $score->reciprocalRank);
    }

    public function test_scores_zero_when_nothing_relevant_was_ranked(): void
    {
        $score = RankingScore::of(collect(['up']), ['coco']);

        $this->assertSame(0.0, $score->recall);
        $this->assertSame(0.0, $score->reciprocalRank);
    }
}

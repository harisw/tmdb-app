<?php

namespace Tests\Feature\Service\Search;

use App\Data\Contexts\ViewerContext;
use App\Data\DTOs\SearchFiltersData;
use App\Models\Genre;
use App\Models\Keyword;
use App\Models\Language;
use App\Models\Title;
use App\Services\Search\HybridSearchService;
use App\Services\Search\TitleSearchService;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Mockery\MockInterface;
use Tests\TestCase;

class TitleSearchServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();
    }

    /**
     * @param  list<int>  $ids
     */
    private function rankerReturns(array $ids): TitleSearchService
    {
        $this->mock(HybridSearchService::class, function (MockInterface $mock) use ($ids): void {
            $mock->shouldReceive('hybridIds')->andReturn(collect($ids));
        });

        return app(TitleSearchService::class);
    }

    /**
     * @param  Paginator<int, Title>  $results
     * @return list<int>
     */
    private function ids(Paginator $results): array
    {
        return collect($results->items())->pluck('id')->all();
    }

    public function test_quick_returns_titles_in_ranked_order(): void
    {
        [$first, $second, $third] = Title::factory(3)->create();

        $service = $this->rankerReturns([$third->id, $first->id, $second->id]);

        $this->assertSame([$third->id, $first->id, $second->id], $this->ids($service->quick('anything', new ViewerContext)));
    }

    public function test_browse_without_a_query_lists_newest_first(): void
    {
        $older = Title::factory()->create(['created_at' => now()->subDay()]);
        $newer = Title::factory()->create(['created_at' => now()]);

        $ids = $this->ids(app(TitleSearchService::class)->browse(new SearchFiltersData, new ViewerContext));

        $this->assertSame([$newer->id, $older->id], $ids);
    }

    public function test_browse_applies_language_genre_and_tag_filters(): void
    {
        $language = Language::factory()->create();
        $genre = Genre::factory()->create();
        $keyword = Keyword::factory()->create();

        $match = Title::factory()->create(['language_id' => $language->id]);
        $match->genres()->attach($genre);
        $match->keywords()->attach($keyword);

        $wrongTag = Title::factory()->create(['language_id' => $language->id]);
        $wrongTag->genres()->attach($genre);
        Title::factory()->create();

        $ids = $this->ids(app(TitleSearchService::class)
            ->browse(new SearchFiltersData(lang: [$language->code], gen: [$genre->slug], tag: [$keyword->slug]), new ViewerContext));

        $this->assertSame([$match->id], $ids);
    }

    public function test_browse_with_an_unknown_filter_value_matches_nothing(): void
    {
        Title::factory()->create();

        $this->assertSame([], $this->ids(app(TitleSearchService::class)->browse(new SearchFiltersData(gen: ['no-such-genre']), new ViewerContext)));
    }

    public function test_browse_with_a_query_keeps_the_ranked_order(): void
    {
        [$first, $second] = Title::factory(2)->create();

        $service = $this->rankerReturns([$second->id, $first->id]);

        $this->assertSame([$second->id, $first->id], $this->ids($service->browse(new SearchFiltersData(q: 'space'), new ViewerContext)));
    }

    public function test_titles_the_ranker_did_not_return_are_excluded(): void
    {
        [$ranked, $unranked] = Title::factory(2)->create();

        $results = $this->rankerReturns([$ranked->id])->quick('anything', new ViewerContext);

        $this->assertSame([$ranked->id], $this->ids($results));
        $this->assertNotContains($unranked->id, $this->ids($results));
    }

    public function test_an_empty_ranking_returns_nothing(): void
    {
        Title::factory(2)->create();

        $this->assertSame([], $this->ids($this->rankerReturns([])->browse(new SearchFiltersData(q: 'nothing'), new ViewerContext)));
    }

    public function test_quick_reports_more_results_beyond_its_limit(): void
    {
        $titles = Title::factory(11)->create();

        $results = $this->rankerReturns($titles->pluck('id')->all())->quick('anything', new ViewerContext);

        $this->assertCount(10, $results->items());
        $this->assertTrue($results->hasMorePages());
    }
}

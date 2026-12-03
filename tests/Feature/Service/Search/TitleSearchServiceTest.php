<?php

namespace Tests\Feature\Service\Search;

use App\Data\DTOs\SearchFiltersData;
use App\Models\Genre;
use App\Models\Keyword;
use App\Models\Language;
use App\Models\Title;
use App\Services\Search\HybridSearchService;
use App\Services\Search\TitleSearchService;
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

    public function test_quick_returns_titles_in_ranked_order(): void
    {
        [$first, $second, $third] = Title::factory(3)->create();

        $service = $this->rankerReturns([$third->id, $first->id, $second->id]);

        $this->assertSame([$third->id, $first->id, $second->id], $service->quick('anything', 10)->pluck('id')->all());
    }

    public function test_browse_without_a_query_lists_newest_first(): void
    {
        $older = Title::factory()->create(['created_at' => now()->subDay()]);
        $newer = Title::factory()->create(['created_at' => now()]);

        $ids = app(TitleSearchService::class)->browse(new SearchFiltersData)->pluck('id')->all();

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

        $ids = app(TitleSearchService::class)
            ->browse(new SearchFiltersData(lang: $language->code, gen: $genre->slug, tag: $keyword->slug))
            ->pluck('id')
            ->all();

        $this->assertSame([$match->id], $ids);
    }

    public function test_browse_with_an_unknown_filter_value_matches_nothing(): void
    {
        Title::factory()->create();

        $this->assertSame(0, app(TitleSearchService::class)->browse(new SearchFiltersData(gen: 'no-such-genre'))->count());
    }

    public function test_browse_with_a_query_keeps_the_ranked_order(): void
    {
        [$first, $second] = Title::factory(2)->create();

        $service = $this->rankerReturns([$second->id, $first->id]);

        $this->assertSame([$second->id, $first->id], $service->browse(new SearchFiltersData(q: 'space'))->pluck('id')->all());
    }
}

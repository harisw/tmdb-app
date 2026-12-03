<?php

namespace Tests\Feature\Service\Catalog;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\TitleSort;
use App\Domain\Enums\TitleType;
use App\Models\Genre;
use App\Models\Keyword;
use App\Models\Provider;
use App\Models\Title;
use App\Models\TitleProvider;
use App\Models\User;
use App\Services\Catalog\TitleBrowseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TitleBrowseServiceTest extends TestCase
{
    use RefreshDatabase;

    private TitleBrowseService $browse;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();
        $this->browse = app(TitleBrowseService::class);
    }

    public function test_popular_by_genre_keeps_the_most_popular_titles_of_each_genre(): void
    {
        [$drama, $comedy] = Genre::factory(2)->create();
        $titles = collect([10, 30, 20])->map(fn (int $popularity) => Title::factory()->create(['popularity' => $popularity]));
        $drama->titles()->attach($titles->pluck('id'));
        $comedy->titles()->attach($titles[0]->id);

        $rows = $this->browse->popularByGenre(collect([$drama, $comedy]), new ViewerContext, 2);

        $this->assertSame([$titles[1]->id, $titles[2]->id], $rows[$drama->id]->pluck('id')->all());
        $this->assertSame([$titles[0]->id], $rows[$comedy->id]->pluck('id')->all());
    }

    public function test_popular_by_provider_keeps_the_most_popular_titles_of_each_provider(): void
    {
        $netflix = Provider::factory()->create();
        $empty = Provider::factory()->create();
        $titles = collect([10, 30, 20])->map(fn (int $popularity) => Title::factory()->create(['popularity' => $popularity]));
        $titles->each(fn (Title $title) => TitleProvider::factory()->create(['title_id' => $title->id, 'provider_id' => $netflix->id]));

        $rows = $this->browse->popularByProvider(collect([$netflix, $empty]), new ViewerContext, 2);

        $this->assertSame([$titles[1]->id, $titles[2]->id], $rows[$netflix->id]->pluck('id')->all());
        $this->assertFalse($rows->has($empty->id));
    }

    public function test_popular_by_provider_runs_the_same_number_of_queries_for_any_number_of_providers(): void
    {
        $providers = Provider::factory(4)->create();
        $providers->each(fn (Provider $provider) => TitleProvider::factory(2)->create(['provider_id' => $provider->id]));

        $queriesFor = function (int $count) use ($providers): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->browse->popularByProvider($providers->take($count), new ViewerContext, 15);
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $this->assertSame($queriesFor(1), $queriesFor(4));
    }

    public function test_popular_by_provider_honours_the_viewers_title_type(): void
    {
        $provider = Provider::factory()->create();
        $movie = Title::factory()->create(['type' => TitleType::MOVIE]);
        $show = Title::factory()->create(['type' => TitleType::TV]);
        foreach ([$movie, $show] as $title) {
            TitleProvider::factory()->create(['title_id' => $title->id, 'provider_id' => $provider->id]);
        }
        $viewer = new ViewerContext(titleType: TitleType::TV);
        $this->app->instance(ViewerContext::class, $viewer);

        $rows = $this->browse->popularByProvider(collect([$provider]), $viewer, 15);

        $this->assertSame([$show->id], $rows[$provider->id]->pluck('id')->all());
    }

    public function test_for_provider_lists_each_title_once(): void
    {
        $provider = Provider::factory()->create();
        $title = Title::factory()->create();
        TitleProvider::factory(2)->create(['title_id' => $title->id, 'provider_id' => $provider->id]);
        Title::factory()->create();

        $titles = $this->browse->forProvider($provider, TitleSort::POPULAR, new ViewerContext)->items();

        $this->assertSame([$title->id], collect($titles)->pluck('id')->all());
    }

    public function test_for_genre_pages_by_the_chosen_sort_and_continues_from_the_cursor(): void
    {
        $genre = Genre::factory()->create();
        $titles = collect(range(1, 32))->map(fn (int $n) => Title::factory()->create(['popularity' => $n, 'release_date' => now()->subDays($n)]));
        $genre->titles()->attach($titles->pluck('id'));
        Title::factory()->create(['popularity' => 100]);

        $first = $this->browse->forGenre($genre, TitleSort::POPULAR, new ViewerContext);
        $this->app['request']->query->set('cursor', $first->nextCursor()?->encode());
        $second = $this->browse->forGenre($genre, TitleSort::POPULAR, new ViewerContext);

        $this->assertSame(range(32, 3), $first->getCollection()->pluck('popularity')->map(fn ($p) => (int) $p)->all());
        $this->assertSame([2, 1], $second->getCollection()->pluck('popularity')->map(fn ($p) => (int) $p)->all());

        $this->app['request']->query->remove('cursor');
        $this->assertSame(
            $titles->sortByDesc('release_date')->take(30)->pluck('id')->all(),
            $this->browse->forGenre($genre, TitleSort::NEWEST, new ViewerContext)->getCollection()->pluck('id')->all(),
        );
    }

    public function test_for_genre_returns_cards_with_their_relations_loaded(): void
    {
        $genre = Genre::factory()->create();
        $title = Title::factory()->create();
        $genre->titles()->attach($title);

        $card = $this->browse->forGenre($genre, TitleSort::POPULAR, new ViewerContext)->getCollection()->sole();

        $this->assertSame($title->name, $card->name);
        $this->assertTrue($card->relationLoaded('genres'));
        $this->assertTrue($card->relationLoaded('titleProviders'));
    }

    public function test_for_genre_honours_the_viewers_title_type_and_avoided_tags(): void
    {
        $genre = Genre::factory()->create();
        $avoided = Keyword::factory()->create();
        $movie = Title::factory()->create(['type' => TitleType::MOVIE]);
        $show = Title::factory()->create(['type' => TitleType::TV]);
        $avoidedShow = Title::factory()->create(['type' => TitleType::TV]);
        $avoidedShow->keywords()->attach($avoided);
        $genre->titles()->attach([$movie->id, $show->id, $avoidedShow->id]);
        $user = User::factory()->create();
        $user->avoidedKeywords()->attach($avoided);
        $viewer = new ViewerContext(user: $user, titleType: TitleType::TV);
        $this->app->instance(ViewerContext::class, $viewer);

        $titles = $this->browse->forGenre($genre, TitleSort::POPULAR, $viewer)->getCollection();

        $this->assertSame([$show->id], $titles->pluck('id')->all());
    }

    public function test_for_keyword_lists_the_most_recently_added_first(): void
    {
        $keyword = Keyword::factory()->create();
        $older = Title::factory()->create(['created_at' => now()->subDay()]);
        $newer = Title::factory()->create(['created_at' => now()]);
        $keyword->titles()->attach([$older->id, $newer->id]);

        $titles = $this->browse->forKeyword($keyword, new ViewerContext)->getCollection();

        $this->assertSame([$newer->id, $older->id], $titles->pluck('id')->all());
    }

    public function test_popular_by_genre_runs_the_same_number_of_queries_for_any_number_of_genres(): void
    {
        $genres = Genre::factory(4)->create();
        $genres->each(fn (Genre $genre) => $genre->titles()->attach(Title::factory(2)->create()->pluck('id')));

        $queriesFor = function (int $count) use ($genres): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->browse->popularByGenre($genres->take($count), new ViewerContext, 15);
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $this->assertSame($queriesFor(1), $queriesFor(4));
    }
}

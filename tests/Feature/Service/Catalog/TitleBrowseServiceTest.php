<?php

namespace Tests\Feature\Service\Catalog;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\TitleSort;
use App\Domain\Enums\TitleType;
use App\Models\Genre;
use App\Models\Provider;
use App\Models\Title;
use App\Models\TitleProvider;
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
}

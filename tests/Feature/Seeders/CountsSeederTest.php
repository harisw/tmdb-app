<?php

namespace Tests\Feature\Seeders;

use App\Models\Genre;
use App\Models\Keyword;
use App\Models\Language;
use App\Models\Provider;
use App\Models\Title;
use App\Models\TitleProvider;
use Database\Seeders\CountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CountsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_counts_titles_per_genre_keyword_and_language(): void
    {
        $language = Language::factory()->create();
        $genre = Genre::factory()->create(['count' => 0]);
        $keyword = Keyword::factory()->create(['count' => 0]);
        $titles = Title::factory(3)->create(['language_id' => $language->id]);
        $genre->titles()->attach($titles->pluck('id'));
        $keyword->titles()->attach($titles->first());

        $this->seed(CountsSeeder::class);

        $this->assertSame(3, $genre->fresh()->count);
        $this->assertSame(1, $keyword->fresh()->count);
        $this->assertSame(3, $language->fresh()->count);
    }

    public function test_counts_each_title_once_per_provider(): void
    {
        $provider = Provider::factory()->create(['count' => 0]);
        $title = Title::factory()->create();
        TitleProvider::factory(2)->create(['title_id' => $title->id, 'provider_id' => $provider->id]);
        TitleProvider::factory()->create(['provider_id' => $provider->id]);

        $this->seed(CountsSeeder::class);

        $this->assertSame(2, $provider->fresh()->count);
    }

    public function test_resets_the_count_of_an_entry_that_lost_its_titles(): void
    {
        $genre = Genre::factory()->create(['count' => 7]);

        $this->seed(CountsSeeder::class);

        $this->assertSame(0, $genre->fresh()->count);
    }

    public function test_leaves_rows_whose_count_is_already_right_untouched(): void
    {
        $genre = Genre::factory()->create(['count' => 0]);
        $genre->titles()->attach(Title::factory()->create());
        $this->seed(CountsSeeder::class);
        $version = fn () => DB::scalar('SELECT xmin::text FROM genres WHERE id = ?', [$genre->id]);
        $before = $version();

        $this->seed(CountsSeeder::class);

        $this->assertSame($before, $version());
    }
}

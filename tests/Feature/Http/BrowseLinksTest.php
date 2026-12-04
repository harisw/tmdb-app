<?php

namespace Tests\Feature\Http;

use App\Models\Genre;
use App\Models\Keyword;
use App\Models\Provider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrowseLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_genre_and_provider_links_ignore_the_host_that_filled_the_cache(): void
    {
        Genre::factory()->create(['slug' => 'crime', 'count' => 3]);
        Provider::factory()->create(['slug' => 'harborflix', 'count' => 3]);

        $this->get('http://15.165.105.45/')->assertOk();

        $this->get('/')->assertInertia(fn ($page) => $page
            ->where('topGenres.0.url', '/genre/crime')
            ->where('topProviders.0.url', '/provider/harborflix'));
    }

    public function test_keyword_links_are_relative(): void
    {
        $keyword = Keyword::factory()->create(['slug' => 'heist']);

        $this->assertSame('/tag/heist', $keyword->url);
    }
}

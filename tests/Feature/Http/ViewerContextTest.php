<?php

namespace Tests\Feature\Http;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\TitleType;
use App\Models\Country;
use App\Models\Genre;
use App\Models\Title;
use App\Models\TitleProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class ViewerContextTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();
    }

    public function test_guest_country_cookie_limits_the_providers_of_a_title_lookup(): void
    {
        $title = Title::factory()->create();
        $local = TitleProvider::factory()->create(['title_id' => $title->id]);
        TitleProvider::factory()->create(['title_id' => $title->id]);
        $iso2 = Country::findOrFail($local->country_id)->iso2;

        $this->withCookie(ViewerContext::COUNTRY_COOKIE, $iso2)
            ->withCredentials()
            ->getJson(route('title-show', $title))
            ->assertOk()
            ->assertJsonCount(1, 'title.title_providers')
            ->assertJsonPath('title.title_providers.0.country_id', $local->country_id);
    }

    public function test_signed_in_users_country_wins_over_the_cookie(): void
    {
        $title = Title::factory()->create();
        $own = TitleProvider::factory()->create(['title_id' => $title->id]);
        $other = TitleProvider::factory()->create(['title_id' => $title->id]);
        $user = User::factory()->create(['country_id' => $own->country_id]);

        $this->actingAs($user)
            ->withCookie(ViewerContext::COUNTRY_COOKIE, Country::findOrFail($other->country_id)->iso2)
            ->withCredentials()
            ->getJson(route('title-show', $title))
            ->assertOk()
            ->assertJsonCount(1, 'title.title_providers')
            ->assertJsonPath('title.title_providers.0.country_id', $own->country_id);
    }

    public function test_title_type_cookie_filters_listings(): void
    {
        $genre = Genre::factory()->create();
        $movie = Title::factory()->create(['type' => TitleType::MOVIE]);
        $show = Title::factory()->create(['type' => TitleType::TV]);
        $genre->titles()->attach([$movie->id, $show->id]);

        $this->withCookie(ViewerContext::TITLE_TYPE_COOKIE, TitleType::TV->value)
            ->get(route('titles-by-genre', $genre))
            ->assertInertia(fn ($page) => $page
                ->where('viewer.title_type', TitleType::TV->value)
                ->has('titles.data', 1)
                ->where('titles.data.0.id', $show->id)
            );
    }

    public function test_title_type_cookie_never_hides_a_title_looked_up_directly(): void
    {
        $show = Title::factory()->create(['type' => TitleType::TV]);

        $this->withCookie(ViewerContext::TITLE_TYPE_COOKIE, TitleType::MOVIE->value)
            ->withCredentials()
            ->getJson(route('title-show', $show))
            ->assertOk()
            ->assertJsonPath('title.id', $show->id);

        $this->withCookie(ViewerContext::TITLE_TYPE_COOKIE, TitleType::MOVIE->value)
            ->withCredentials()
            ->getJson(route('title-graph-neighbors', ['title_slug' => $show->slug]))
            ->assertOk()
            ->assertJsonPath('node.id', $show->id);
    }

    public function test_an_unknown_title_type_cookie_is_ignored(): void
    {
        $genre = Genre::factory()->create();
        $genre->titles()->attach(Title::factory(2)->create());

        $this->withCookie(ViewerContext::TITLE_TYPE_COOKIE, 'anime')
            ->get(route('titles-by-genre', $genre))
            ->assertInertia(fn ($page) => $page
                ->where('viewer.title_type', null)
                ->has('titles.data', 2)
            );
    }

    public function test_viewer_prop_reports_the_guest_country(): void
    {
        $country = Country::factory()->create();

        $this->withCookie(ViewerContext::COUNTRY_COOKIE, $country->iso2)
            ->get(route('all-genres'))
            ->assertInertia(fn ($page) => $page->where('viewer.country', $country->iso2));
    }
}

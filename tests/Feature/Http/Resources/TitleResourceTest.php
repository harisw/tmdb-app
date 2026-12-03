<?php

namespace Tests\Feature\Http\Resources;

use App\Domain\Enums\TitleType;
use App\Http\Resources\TitleResource;
use App\Models\Genre;
use App\Models\Keyword;
use App\Models\Title;
use App\Models\User;
use App\Models\UserTitleState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TitleResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_exposes_only_whitelisted_fields_and_hides_internal_columns(): void
    {
        $title = Title::factory()->create();
        $title->genres()->attach(Genre::factory()->create());
        $title->keywords()->attach(Keyword::factory()->create());

        $response = $this->getJson("/title/{$title->id}")
            ->assertOk()
            ->assertJsonStructure([
                'title' => [
                    'id', 'name', 'slug', 'type', 'rating', 'release_date', 'runtime',
                    'overview', 'backdrop_path', 'poster_path',
                    'genres', 'keywords', 'title_providers', 'user_state',
                ],
            ]);

        foreach (['embedding', 'revenue', 'popularity', 'tmdb_id', 'imdb_id', 'status', 'homepage', 'tagline', 'original_name', 'language_id'] as $field) {
            $response->assertJsonMissingPath("title.{$field}");
        }
    }

    public function test_it_formats_release_date_as_a_year(): void
    {
        $title = Title::factory()->create(['release_date' => '2019-06-01']);

        $this->getJson("/title/{$title->id}")
            ->assertOk()
            ->assertJsonPath('title.release_date', '2019');
    }

    public function test_it_formats_movie_runtime_and_omits_it_for_tv(): void
    {
        $movie = Title::factory()->create(['type' => TitleType::MOVIE, 'runtime' => 136]);
        $show = Title::factory()->create(['type' => TitleType::TV, 'runtime' => 45]);

        $this->assertSame('2h16m', TitleResource::make($movie)->resolve()['runtime']);
        $this->assertNull(TitleResource::make($show)->resolve()['runtime']);
        $this->assertSame('2h', TitleResource::make(Title::factory()->make(['type' => TitleType::MOVIE, 'runtime' => 120]))->resolve()['runtime']);
        $this->assertSame('45m', TitleResource::make(Title::factory()->make(['type' => TitleType::MOVIE, 'runtime' => 45]))->resolve()['runtime']);
    }

    public function test_it_builds_tmdb_image_urls_and_falls_back_to_placeholders(): void
    {
        config(['services.tmdb.img_url' => 'https://img.test/']);
        $title = Title::factory()->create(['poster_path' => '/p.jpg', 'backdrop_path' => null]);

        $data = TitleResource::make($title)->resolve();

        $this->assertSame('https://img.test/w300/p.jpg', $data['poster_path']);
        $this->assertSame('/backdrop-placeholder.svg', $data['backdrop_path']);
        $this->assertSame('/p.jpg', $title->poster_path);
    }

    public function test_user_state_reflects_the_authenticated_users_row(): void
    {
        $user = User::factory()->create();
        $title = Title::factory()->create();
        UserTitleState::factory()->create([
            'user_id' => $user->id,
            'title_id' => $title->id,
            'rate' => 4.5,
            'liked' => true,
            'watched' => true,
            'to_watch' => false,
        ]);
        $this->actingAs($user);

        $this->getJson("/title/{$title->id}")
            ->assertOk()
            ->assertJsonPath('title.user_state.rate', 4.5)
            ->assertJsonPath('title.user_state.watched', true)
            ->assertJsonPath('title.user_state.to_watch', false)
            ->assertJsonPath('title.user_state.liked', true);
    }

    public function test_user_state_liked_reflects_the_column_not_the_rating(): void
    {
        $user = User::factory()->create();
        $title = Title::factory()->create();
        UserTitleState::factory()->create([
            'user_id' => $user->id,
            'title_id' => $title->id,
            'rate' => 5,
            'liked' => false,
        ]);
        $this->actingAs($user);

        $this->getJson("/title/{$title->id}")
            ->assertOk()
            ->assertJsonPath('title.user_state.liked', false);
    }

    public function test_user_state_is_null_unless_the_row_belongs_to_the_current_user(): void
    {
        // Guest viewer: a state row exists, but no one is authenticated.
        $guestTitle = Title::factory()->create();
        UserTitleState::factory()->create(['title_id' => $guestTitle->id, 'watched' => true]);

        $this->getJson("/title/{$guestTitle->id}")
            ->assertOk()
            ->assertJsonPath('title.user_state', null);

        // Authenticated viewer with no row of their own, and another user's row
        // for the same title must not leak.
        $title = Title::factory()->create();
        UserTitleState::factory()->create([
            'user_id' => User::factory()->create()->id,
            'title_id' => $title->id,
            'watched' => true,
        ]);

        $this->actingAs(User::factory()->create())
            ->getJson("/title/{$title->id}")
            ->assertOk()
            ->assertJsonPath('title.user_state', null);
    }
}

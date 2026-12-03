<?php

namespace Tests\Feature\Service\Catalog;

use App\Data\Contexts\ViewerContext;
use App\Models\Genre;
use App\Models\Keyword;
use App\Models\Title;
use App\Models\TitleProvider;
use App\Models\User;
use App\Models\UserTitleState;
use App\Services\Catalog\TitleRelations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TitleRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_loads_genres_keywords_and_every_country_for_an_anonymous_viewer(): void
    {
        $title = Title::factory()->create();
        $title->genres()->attach(Genre::factory()->create());
        $title->keywords()->attach(Keyword::factory()->create());
        TitleProvider::factory(2)->create(['title_id' => $title->id]);

        $loaded = Title::with(TitleRelations::detail(new ViewerContext))->findOrFail($title->id);

        $this->assertCount(1, $loaded->genres);
        $this->assertCount(1, $loaded->keywords);
        $this->assertCount(2, $loaded->titleProviders);
        $this->assertFalse($loaded->relationLoaded('userState'));
    }

    public function test_providers_are_limited_to_the_viewers_country(): void
    {
        $title = Title::factory()->create();
        $local = TitleProvider::factory()->create(['title_id' => $title->id]);
        TitleProvider::factory()->create(['title_id' => $title->id]);

        $loaded = Title::with(TitleRelations::card(new ViewerContext(countryId: $local->country_id)))->findOrFail($title->id);

        $this->assertSame([$local->id], $loaded->titleProviders->pluck('id')->all());
        $this->assertFalse($loaded->relationLoaded('keywords'));
    }

    public function test_user_state_is_loaded_only_for_the_viewers_own_row(): void
    {
        $user = User::factory()->create();
        $title = Title::factory()->create();
        UserTitleState::factory()->create(['title_id' => $title->id]);

        $loaded = Title::with(TitleRelations::detail(new ViewerContext(user: $user)))->findOrFail($title->id);
        $this->assertNull($loaded->userState);

        UserTitleState::factory()->create(['user_id' => $user->id, 'title_id' => $title->id]);

        $loaded = Title::with(TitleRelations::detail(new ViewerContext(user: $user)))->findOrFail($title->id);
        $this->assertSame($user->id, $loaded->userState?->user_id);
    }
}

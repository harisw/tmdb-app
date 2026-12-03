<?php

namespace Tests\Feature\Service\Personalisation;

use App\Data\Contexts\ViewerContext;
use App\Models\Title;
use App\Models\User;
use App\Models\UserTitleState;
use App\Services\Personalisation\RecommendationService;
use App\Services\Personalisation\TasteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class RecommendationServiceTest extends TestCase
{
    use RefreshDatabase;

    private RecommendationService $recommendations;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();
        $this->recommendations = app(RecommendationService::class);
    }

    private function userWithTaste(): User
    {
        $user = User::factory()->create();
        Title::factory(2)->embedded()->create()->each(fn (Title $title) => UserTitleState::factory()->create([
            'user_id' => $user->id,
            'title_id' => $title->id,
            'liked' => true,
            'rate' => null,
        ]));
        app(TasteService::class)->recompute($user);

        return $user->refresh();
    }

    public function test_guests_and_users_without_a_taste_get_the_popular_feed(): void
    {
        $popular = Title::factory()->create(['popularity' => 90]);
        Title::factory()->create(['popularity' => 10]);

        foreach ([new ViewerContext, new ViewerContext(user: User::factory()->create())] as $viewer) {
            $this->assertFalse($this->recommendations->isPersonalisedFor($viewer));

            $feed = $this->recommendations->homeFeed($viewer, 10);
            $this->assertInstanceOf(CursorPaginator::class, $feed);
            $this->assertSame($popular->id, $feed->items()[0]->id);
        }
    }

    public function test_users_with_a_taste_get_recommendations_excluding_titles_they_know(): void
    {
        $user = $this->userWithTaste();
        $unseen = Title::factory()->embedded()->create();
        $viewer = new ViewerContext(user: $user);

        $this->assertTrue($this->recommendations->isPersonalisedFor($viewer));

        $feed = $this->recommendations->homeFeed($viewer, 10);
        $this->assertInstanceOf(Paginator::class, $feed);
        $this->assertSame([$unseen->id], collect($feed->items())->pluck('id')->all());
    }
}

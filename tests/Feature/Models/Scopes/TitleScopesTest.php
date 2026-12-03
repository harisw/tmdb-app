<?php

namespace Tests\Feature\Models\Scopes;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\TitleType;
use App\Models\Keyword;
use App\Models\Scopes\AvoidedKeywordScope;
use App\Models\Scopes\TitleTypeScope;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class TitleScopesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();
    }

    private function viewAs(ViewerContext $viewer): void
    {
        $this->app->instance(ViewerContext::class, $viewer);
    }

    // ---------------------------------------------------------------------
    // TitleTypeScope — filters by the viewer's title type
    // ---------------------------------------------------------------------

    public function test_title_type_scope_filters_by_the_viewers_title_type(): void
    {
        Title::factory(2)->create(['type' => TitleType::MOVIE->value]);
        Title::factory()->create(['type' => TitleType::TV->value]);

        $this->viewAs(new ViewerContext(titleType: TitleType::MOVIE));

        $this->assertCount(2, Title::all());
    }

    public function test_title_type_scope_is_inert_without_a_title_type(): void
    {
        Title::factory(2)->create(['type' => TitleType::MOVIE->value]);
        Title::factory()->create(['type' => TitleType::TV->value]);

        $this->viewAs(new ViewerContext);

        $this->assertCount(3, Title::all());
    }

    public function test_title_type_scope_can_be_bypassed(): void
    {
        Title::factory(2)->create(['type' => TitleType::MOVIE->value]);
        Title::factory()->create(['type' => TitleType::TV->value]);

        $this->viewAs(new ViewerContext(titleType: TitleType::MOVIE));

        $this->assertCount(3, Title::withoutGlobalScope(TitleTypeScope::class)->get());
    }

    // ---------------------------------------------------------------------
    // AvoidedKeywordScope — hides titles tagged with the viewer's avoided keywords
    // ---------------------------------------------------------------------

    public function test_avoided_keyword_scope_hides_titles_with_any_avoided_keyword(): void
    {
        [$zombie, $gore, $comedy] = Keyword::factory(3)->create();
        $kept = Title::factory()->create();
        Title::factory()->create()->keywords()->attach($zombie->id);
        Title::factory()->create()->keywords()->attach([$gore->id, $comedy->id]);
        $kept->keywords()->attach($comedy->id);

        $user = User::factory()->create();
        $user->avoidedKeywords()->attach([$zombie->id, $gore->id]);
        $this->viewAs(new ViewerContext(user: $user));

        $this->assertSame([$kept->id], Title::pluck('id')->all());
    }

    public function test_avoided_keyword_scope_is_inert_when_nothing_is_avoided(): void
    {
        Title::factory(2)->create()->each(fn (Title $title) => $title->keywords()->attach(Keyword::factory()->create()));

        $this->viewAs(new ViewerContext(user: User::factory()->create()));

        $this->assertCount(2, Title::all());
    }

    public function test_avoided_keyword_scope_only_applies_the_viewers_list(): void
    {
        $zombie = Keyword::factory()->create();
        Title::factory()->create()->keywords()->attach($zombie->id);
        User::factory()->create()->avoidedKeywords()->attach($zombie->id);

        $this->assertCount(1, Title::all());

        $this->viewAs(new ViewerContext(user: User::factory()->create()));

        $this->assertCount(1, Title::all());
    }

    public function test_avoided_keyword_scope_can_be_bypassed(): void
    {
        $zombie = Keyword::factory()->create();
        Title::factory()->create()->keywords()->attach($zombie->id);

        $user = User::factory()->create();
        $user->avoidedKeywords()->attach($zombie->id);
        $this->viewAs(new ViewerContext(user: $user));

        $this->assertCount(1, Title::withoutGlobalScope(AvoidedKeywordScope::class)->get());
    }

    // ---------------------------------------------------------------------
    // Outside a web request (jobs, commands) no viewer is bound
    // ---------------------------------------------------------------------

    public function test_scopes_are_inert_without_a_bound_viewer_even_when_a_user_is_authenticated(): void
    {
        $zombie = Keyword::factory()->create();
        Title::factory()->create(['type' => TitleType::TV->value])->keywords()->attach($zombie->id);
        Title::factory()->create(['type' => TitleType::MOVIE->value]);

        $user = User::factory()->create();
        $user->avoidedKeywords()->attach($zombie->id);
        $this->actingAs($user);

        $this->assertNull(ViewerContext::current());
        $this->assertCount(2, Title::all());
    }
}

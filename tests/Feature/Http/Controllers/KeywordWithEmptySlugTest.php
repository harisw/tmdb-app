<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Keyword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class KeywordWithEmptySlugTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();
    }

    public function test_tags_page_renders_when_a_keyword_has_an_empty_slug(): void
    {
        $this->withoutExceptionHandling();

        Keyword::factory()->create(['slug' => 'heist', 'count' => 20]);
        Keyword::factory()->create(['slug' => '', 'count' => 10]);

        $this->get('/tags')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('AllKeywords')
                ->has('tags', 2)
            );
    }
}

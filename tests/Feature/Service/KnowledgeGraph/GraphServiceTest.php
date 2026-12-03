<?php

namespace Tests\Feature\Service\KnowledgeGraph;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\TitleType;
use App\Http\Resources\GraphLinkResource;
use App\Models\Title;
use App\Services\KnowledgeGraph\GraphService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class GraphServiceTest extends TestCase
{
    use RefreshDatabase;

    private GraphService $graph;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();
        config(['features.knowledge_graph.min_score' => 0.5]);
        $this->graph = app(GraphService::class);
    }

    public function test_the_neighbourhood_root_ignores_the_viewers_title_type(): void
    {
        $show = Title::factory()->create(['type' => TitleType::TV]);
        $this->app->instance(ViewerContext::class, new ViewerContext(titleType: TitleType::MOVIE));

        $this->assertSame($show->id, $this->graph->neighbourhood($show->slug, 8)->root->id);

        $this->expectException(ModelNotFoundException::class);
        $this->graph->neighbourhood('no-such-title', 8);
    }

    public function test_neighbours_keep_the_strongest_links_above_the_minimum_score(): void
    {
        $root = Title::factory()->create();
        [$strong, $medium, $weak, $extra] = Title::factory(4)->create();
        $root->similarTitles()->attach([
            $strong->id => ['score' => 0.9, 'reasons' => []],
            $medium->id => ['score' => 0.7, 'reasons' => []],
            $extra->id => ['score' => 0.6, 'reasons' => []],
            $weak->id => ['score' => 0.4, 'reasons' => []],
        ]);

        $neighbours = $this->graph->neighbourhood($root->slug, 2)->neighbours;

        $this->assertSame([$strong->id, $medium->id], $neighbours->pluck('id')->all());
        $this->assertSame(
            ['source' => $root->id, 'target' => $strong->id, 'score' => 0.9, 'reasons' => []],
            GraphLinkResource::make($neighbours[0])->resolve(),
        );
    }

    public function test_similar_to_keeps_links_above_the_minimum_score_with_viewer_relations(): void
    {
        $root = Title::factory()->create();
        [$strong, $weak] = Title::factory(2)->create();
        $root->similarTitles()->attach([
            $strong->id => ['score' => 0.9, 'reasons' => []],
            $weak->id => ['score' => 0.4, 'reasons' => []],
        ]);

        $similar = $this->graph->similarTo($root, new ViewerContext, 12);

        $this->assertSame([$strong->id], $similar->pluck('id')->all());
        $this->assertTrue($similar[0]->relationLoaded('genres'));
    }
}

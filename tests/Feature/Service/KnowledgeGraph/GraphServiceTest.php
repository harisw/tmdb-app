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

    public function test_root_ignores_the_viewers_title_type(): void
    {
        $show = Title::factory()->create(['type' => TitleType::TV]);
        $this->app->instance(ViewerContext::class, new ViewerContext(titleType: TitleType::MOVIE));

        $this->assertSame($show->id, $this->graph->root($show->slug)->id);

        $this->expectException(ModelNotFoundException::class);
        $this->graph->root('no-such-title');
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

        $neighbours = $this->graph->neighbours($root, 2);

        $this->assertSame([$strong->id, $medium->id], $neighbours->pluck('id')->all());
        $this->assertSame(
            ['source' => $root->id, 'target' => $strong->id, 'score' => 0.9, 'reasons' => []],
            GraphLinkResource::make($neighbours[0])->resolve(),
        );
    }
}

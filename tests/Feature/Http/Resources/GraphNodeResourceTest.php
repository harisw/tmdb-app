<?php

namespace Tests\Feature\Http\Resources;

use App\Domain\Enums\TitleType;
use App\Http\Resources\GraphNodeResource;
use App\Models\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GraphNodeResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_renders_the_compact_graph_node_shape(): void
    {
        config(['services.tmdb.img_url' => 'https://img.test/']);
        $title = Title::factory()->create([
            'type' => TitleType::TV,
            'poster_path' => '/p.jpg',
            'release_date' => '2019-06-01',
            'rating' => 7.5,
        ]);

        $this->assertSame([
            'id' => $title->id,
            'slug' => $title->slug,
            'name' => $title->name,
            'poster_path' => 'https://img.test/w300/p.jpg',
            'year' => '2019',
            'rating' => $title->rating,
            'type' => TitleType::TV->value,
        ], GraphNodeResource::make($title)->resolve());
    }

    public function test_it_uses_placeholders_for_missing_posters_and_dates(): void
    {
        $title = Title::factory()->create(['poster_path' => null, 'release_date' => null]);

        $node = GraphNodeResource::make($title)->resolve();

        $this->assertSame('/poster-placeholder.svg', $node['poster_path']);
        $this->assertNull($node['year']);
    }
}

<?php

namespace Tests\Feature\Jobs;

use App\Jobs\GenerateTitleEmbeddingsChunkJob;
use App\Models\Keyword;
use App\Models\Title;
use App\Models\TitleEmbedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GenerateTitleEmbeddingsChunkJobTest extends TestCase
{
    use RefreshDatabase;

    private function fakeOpenAi(): void
    {
        Http::fake(['api.openai.com/*' => fn (Request $request) => Http::response([
            'data' => collect($request['input'])
                ->map(fn (string $input, int $i) => ['index' => $i, 'embedding' => array_fill(0, TitleEmbedding::DIMENSIONS, 0.5)])
                ->all(),
        ])]);
    }

    public function test_leaves_keywords_excluded_from_similarity_out_of_the_document(): void
    {
        $this->fakeOpenAi();
        $title = Title::factory()->create();
        $title->keywords()->attach([
            Keyword::factory()->create(['name' => 'based on novel', 'use_in_similarity' => false])->id,
            Keyword::factory()->create(['name' => 'heist'])->id,
        ]);

        GenerateTitleEmbeddingsChunkJob::dispatchSync([$title->id]);

        Http::assertSent(fn (Request $request) => str_contains($request['input'][0], 'heist')
            && ! str_contains($request['input'][0], 'based on novel'));
        $this->assertModelExists($title->embedding);
    }

    public function test_replaces_an_existing_embedding(): void
    {
        $this->fakeOpenAi();
        $title = Title::factory()->embedded([0 => 1.0])->create();

        GenerateTitleEmbeddingsChunkJob::dispatchSync([$title->id]);

        $this->assertStringStartsWith('[0.5,0.5,', TitleEmbedding::sole()->embedding);
    }

    public function test_dates_the_embedding_from_when_its_document_was_read(): void
    {
        $this->freezeSecond();
        $readAt = now();
        Http::fake(['api.openai.com/*' => function () {
            $this->travel(5)->seconds();

            return Http::response(['data' => [['index' => 0, 'embedding' => array_fill(0, TitleEmbedding::DIMENSIONS, 0.5)]]]);
        }]);

        GenerateTitleEmbeddingsChunkJob::dispatchSync([Title::factory()->create()->id]);

        $this->assertEquals($readAt, TitleEmbedding::sole()->updated_at);
    }
}

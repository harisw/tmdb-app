<?php

namespace Tests\Feature\Jobs;

use App\Jobs\EnrichTitleEmbeddingsBatchJob;
use App\Jobs\GenerateTitleEmbeddingsChunkJob;
use App\Models\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EnrichTitleEmbeddingsBatchJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatches_only_titles_without_an_embedding(): void
    {
        Queue::fake();
        Title::factory()->embedded()->create();
        $missing = Title::factory()->create();

        (new EnrichTitleEmbeddingsBatchJob)->handle();

        Queue::assertPushed(GenerateTitleEmbeddingsChunkJob::class, 1);
        Queue::assertPushed(GenerateTitleEmbeddingsChunkJob::class, fn (GenerateTitleEmbeddingsChunkJob $job) => $job->titleIds === [$missing->id]);
    }

    public function test_dispatches_nothing_when_every_title_is_embedded(): void
    {
        Queue::fake();
        Title::factory()->embedded()->create();

        (new EnrichTitleEmbeddingsBatchJob)->handle();

        Queue::assertNothingPushed();
    }
}

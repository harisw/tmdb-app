<?php

namespace Tests\Feature\Jobs;

use App\Domain\Enums\CreditJob;
use App\Jobs\EnrichSearchEmbeddingsBatchJob;
use App\Jobs\GenerateSearchEmbeddingsChunkJob;
use App\Models\Person;
use App\Models\Title;
use App\Models\TitleSearchEmbedding;
use App\Services\Search\SearchDocumentBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EnrichSearchEmbeddingsBatchJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_queues_missing_and_stale_titles_by_popularity(): void
    {
        Queue::fake();
        $missing = Title::factory()->create(['popularity' => 10]);
        $stale = Title::factory()->create(['popularity' => 20]);
        TitleSearchEmbedding::factory()->for($stale)->create(['document_version' => SearchDocumentBuilder::VERSION - 1]);
        TitleSearchEmbedding::factory()->create();

        (new EnrichSearchEmbeddingsBatchJob(10))->handle();

        Queue::assertPushed(GenerateSearchEmbeddingsChunkJob::class, 1);
        Queue::assertPushed(GenerateSearchEmbeddingsChunkJob::class,
            fn (GenerateSearchEmbeddingsChunkJob $job) => $job->titleIds === [$stale->id, $missing->id]);
    }

    public function test_splits_titles_into_chunks_of_fifty(): void
    {
        Queue::fake();
        Title::factory(80)->create();

        (new EnrichSearchEmbeddingsBatchJob(70))->handle();

        Queue::assertPushed(GenerateSearchEmbeddingsChunkJob::class, 2);
        Queue::assertPushed(GenerateSearchEmbeddingsChunkJob::class, fn ($job) => count($job->titleIds) === 50);
        Queue::assertPushed(GenerateSearchEmbeddingsChunkJob::class, fn ($job) => count($job->titleIds) === 20);
    }

    public function test_queues_nothing_when_every_title_is_current(): void
    {
        Queue::fake();
        TitleSearchEmbedding::factory()->create();

        (new EnrichSearchEmbeddingsBatchJob(10))->handle();

        Queue::assertNothingPushed();
    }

    public function test_rebuilds_embeddings_that_are_older_than_a_credit(): void
    {
        Queue::fake();
        $outdated = Title::factory()->create();
        TitleSearchEmbedding::factory()->for($outdated)->create();
        $current = Title::factory()->create(['credits_filled_at' => now()]);
        $current->people()->attach(Person::factory()->create(), ['job' => CreditJob::CAST, 'order' => 0]);
        $this->travel(1)->hours();
        TitleSearchEmbedding::factory()->for($current)->create();
        $outdated->update(['credits_filled_at' => now()]);
        $outdated->people()->attach(Person::factory()->create(), ['job' => CreditJob::CAST, 'order' => 0]);

        (new EnrichSearchEmbeddingsBatchJob(10))->handle();

        Queue::assertPushed(GenerateSearchEmbeddingsChunkJob::class, 1);
        Queue::assertPushed(GenerateSearchEmbeddingsChunkJob::class, fn (GenerateSearchEmbeddingsChunkJob $job) => $job->titleIds === [$outdated->id]);
    }
}

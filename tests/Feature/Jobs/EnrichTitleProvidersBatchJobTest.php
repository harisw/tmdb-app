<?php

namespace Tests\Feature\Jobs;

use App\Jobs\EnrichTitleJob;
use App\Jobs\EnrichTitleProvidersBatchJob;
use App\Models\Title;
use App\Models\TitleProvider;
use Illuminate\Bus\PendingBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class EnrichTitleProvidersBatchJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_batches_title_enrichment_on_the_enrichment_queue(): void
    {
        Bus::fake();
        Title::factory()->create(['tmdb_id' => 1, 'enriched_at' => null]);

        (new EnrichTitleProvidersBatchJob(10))->handle();

        Bus::assertBatched(fn (PendingBatch $batch) => $batch->queue() === 'enrichment'
            && $batch->jobs->first() instanceof EnrichTitleJob);
    }

    public function test_picks_the_most_popular_titles_without_providers_that_are_due(): void
    {
        Bus::fake();
        $due = Title::factory()->create(['popularity' => 50, 'enriched_at' => now()->subMonths(4)]);
        $neverEnriched = Title::factory()->create(['popularity' => 10, 'enriched_at' => null]);
        Title::factory()->create(['popularity' => 90, 'enriched_at' => now()->subDay()]);
        TitleProvider::factory()->create(['title_id' => Title::factory()->create(['popularity' => 99, 'enriched_at' => null])->id]);
        Title::factory()->create(['popularity' => 1, 'enriched_at' => null]);

        (new EnrichTitleProvidersBatchJob(2))->handle();

        Bus::assertBatched(fn (PendingBatch $batch) => $batch->jobs
            ->map(fn (EnrichTitleJob $job) => (fn () => $this->title->id)->call($job))
            ->all() === [$due->id, $neverEnriched->id]);
    }
}

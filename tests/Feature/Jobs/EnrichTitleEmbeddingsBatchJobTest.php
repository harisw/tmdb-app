<?php

namespace Tests\Feature\Jobs;

use App\Domain\Enums\CreditJob;
use App\Jobs\EnrichTitleEmbeddingsBatchJob;
use App\Jobs\GenerateTitleEmbeddingsChunkJob;
use App\Models\Person;
use App\Models\Title;
use App\Models\TitleEmbedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EnrichTitleEmbeddingsBatchJobTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function titleWithCredits(array $overrides = []): Title
    {
        $title = Title::factory()->create(['credits_filled_at' => now(), ...$overrides]);
        $title->people()->attach(Person::factory()->create(), ['job' => CreditJob::CAST, 'order' => 0]);

        return $title;
    }

    /**
     * @return list<int>
     */
    private function dispatchedTitleIds(int $limit = 50): array
    {
        Queue::fake();
        (new EnrichTitleEmbeddingsBatchJob($limit))->handle();

        return Queue::pushed(GenerateTitleEmbeddingsChunkJob::class)
            ->flatMap(fn (GenerateTitleEmbeddingsChunkJob $job) => $job->titleIds)
            ->all();
    }

    public function test_dispatches_only_titles_without_an_embedding(): void
    {
        Queue::fake();
        Title::factory()->embedded()->create();
        $missing = $this->titleWithCredits();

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

    public function test_skips_titles_whose_credits_were_never_fetched(): void
    {
        Title::factory()->create(['credits_filled_at' => null]);
        $withoutCreditsOnTmdb = Title::factory()->create(['credits_filled_at' => now()]);

        $this->assertSame([$withoutCreditsOnTmdb->id], $this->dispatchedTitleIds());
    }

    public function test_takes_the_most_popular_titles_first(): void
    {
        $this->titleWithCredits(['popularity' => 1]);
        $popular = $this->titleWithCredits(['popularity' => 90]);

        $this->assertSame([$popular->id], $this->dispatchedTitleIds(limit: 1));
    }

    public function test_rebuilds_an_embedding_older_than_a_credit(): void
    {
        $title = $this->titleWithCredits();
        TitleEmbedding::factory()->for($title)->create(['updated_at' => now()->subHour()]);

        $this->assertSame([$title->id], $this->dispatchedTitleIds());
    }

    public function test_rebuilds_an_embedding_of_unknown_age(): void
    {
        $title = $this->titleWithCredits();
        TitleEmbedding::factory()->for($title)->create();
        TitleEmbedding::query()->toBase()->update(['updated_at' => null]);

        $this->assertSame([$title->id], $this->dispatchedTitleIds());
    }

    public function test_keeps_an_embedding_when_a_refresh_finds_the_same_credits(): void
    {
        $title = $this->titleWithCredits();
        $this->travel(1)->hours();
        TitleEmbedding::factory()->for($title)->create();
        $this->travel(6)->months();
        $title->credits()->update(['updated_at' => now()]);
        $title->update(['credits_filled_at' => now()]);

        $this->assertSame([], $this->dispatchedTitleIds());
    }
}

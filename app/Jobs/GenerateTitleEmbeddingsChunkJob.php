<?php

namespace App\Jobs;

use App\Models\Title;
use App\Models\TitleEmbedding;
use App\Services\KnowledgeGraph\TitleDocumentBuilder;
use App\Services\Llm\OpenAIEmbeddingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateTitleEmbeddingsChunkJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public int $backoff = 30;

    /**
     * @param  int[]  $titleIds
     */
    public function __construct(public readonly array $titleIds)
    {
        $this->onQueue('embeddings');
    }

    public function handle(
        OpenAIEmbeddingService $embeddingService,
        TitleDocumentBuilder $documentBuilder
    ): void {
        $readAt = now();
        $titles = Title::withoutGlobalScopes()
            ->with(['genres', 'collection', 'keywords' => fn ($query) => $query->where('use_in_similarity', true)])
            ->whereIn('id', $this->titleIds)
            ->get()
            ->values(); // guarantee a 0-indexed order that matches the embeddings

        if ($titles->isEmpty()) {
            return;
        }

        $documents = $titles->map(fn (Title $title) => $documentBuilder->build($title))->all();

        // One HTTP request for the whole chunk; embedBatch re-sorts by response
        // index, so $vectors[$i] lines up with $titles[$i].
        $vectors = $embeddingService->embedBatch($documents);

        TitleEmbedding::upsert(
            $titles->map(fn (Title $title, int $i) => [
                'title_id' => $title->id,
                'embedding' => OpenAIEmbeddingService::vectorArrayToLiteral($vectors[$i]),
                'updated_at' => $readAt,
            ])->all(),
            ['title_id'],
            ['embedding', 'updated_at'],
        );
    }
}

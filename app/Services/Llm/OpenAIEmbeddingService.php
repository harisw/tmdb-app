<?php

namespace App\Services\Llm;

use Illuminate\Support\Facades\Http;
use Log;

class OpenAIEmbeddingService
{
    public const TITLE_EMBEDDING_MODEL = 'text-embedding-3-small';

    private const MAX_BATCH = 100;

    /**
     * @return list<float>
     */
    public function embedOne(string $text, ?int $dimensions = null): array
    {
        return $this->embedBatch([$text], $dimensions)[0];
    }

    /**
     * @param  list<string>  $texts
     * @return list<list<float>>
     */
    public function embedBatch(array $texts, ?int $dimensions = null): array
    {
        if (blank(config('services.openai.key'))) {
            throw new \RuntimeException('OpenAI embedding is not configured: OPENAI_API_KEY is empty.');
        }

        $response = Http::keepAlive()
            ->withToken(config('services.openai.key'))
            ->timeout(60)
            ->post('https://api.openai.com/v1/embeddings', array_filter([
                'model' => self::TITLE_EMBEDDING_MODEL,
                'input' => $texts,
                'encoding_format' => 'float',
                'dimensions' => $dimensions,
            ]));

        if ($response->failed()) {
            Log::error('OpenAI embedding failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException('OpenAI embedding request failed: '.$response->status());
        }

        // Sort by index to guarantee order matches input
        /** @var list<array{index: int, embedding: list<float>}> $items */
        $items = $response->json('data');
        $data = collect($items)
            ->sortBy('index')
            ->values();

        return $data->map(fn ($item) => $item['embedding'])->all();
    }

    /**
     * @param  list<string>  $texts
     * @return list<list<float>>
     */
    public function embedBatchChunked(array $texts, int $chunkSize = self::MAX_BATCH): array
    {
        $results = [];
        foreach (array_chunk($texts, $chunkSize) as $chunk) {
            $results[] = $this->embedBatch($chunk);
        }

        return array_merge(...$results);
    }

    /**
     * @param  array<int, float>  $vector
     */
    public static function vectorArrayToLiteral(array $vector): string
    {
        return '['.implode(',', $vector).']';
    }
}

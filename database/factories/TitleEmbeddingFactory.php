<?php

namespace Database\Factories;

use App\Models\Title;
use App\Models\TitleEmbedding;
use App\Services\Llm\OpenAIEmbeddingService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TitleEmbedding>
 */
class TitleEmbeddingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title_id' => Title::factory(),
            'embedding' => self::literal([0 => 1.0]),
        ];
    }

    /**
     * @param  array<int, float>  $weights  dimension => value, every other dimension is 0
     */
    public function weighted(array $weights): static
    {
        return $this->state(['embedding' => self::literal($weights)]);
    }

    /**
     * @param  array<int, float>  $weights
     */
    private static function literal(array $weights): string
    {
        return OpenAIEmbeddingService::vectorArrayToLiteral(array_replace(array_fill(0, TitleEmbedding::DIMENSIONS, 0.0), $weights));
    }
}

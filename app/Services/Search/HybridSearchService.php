<?php

namespace App\Services\Search;

use App\Data\DTOs\Search\LexicalMatches;
use App\Data\DTOs\SearchFiltersData;
use App\Domain\Enums\FusionMethod;
use App\Models\Title;
use App\Models\TitleSearchEmbedding;
use App\Services\Llm\OpenAIEmbeddingService;
use App\Services\Telemetry\LatencyTrace;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use IntlBreakIterator;
use RuntimeException;

class HybridSearchService
{
    public const HYDE_MIN_WORDS = 3;

    private const TRIGRAM_THRESHOLD = 0.4;

    private const CONFIDENT_WORD_SIMILARITY = 0.65;

    private const GUESSED_NAME_SIMILARITY = 0.5;

    public function __construct(
        private readonly OpenAIEmbeddingService $embeddingService,
        private readonly HypotheticalDocumentGenerator $documentGenerator,
        private readonly LatencyTrace $trace,
    ) {}

    /**
     * @return Collection<int, int>
     */
    public function hybridIds(string $text, int $limit = 50, SearchFiltersData $filters = new SearchFiltersData): Collection
    {
        return $this->rankHybrid($text, $this->lexicalMatches($text, $limit, $filters), $limit, $filters);
    }

    /**
     * @return Collection<int, int>
     */
    public function hydeIds(string $text, int $limit = 50, SearchFiltersData $filters = new SearchFiltersData): Collection
    {
        $lexical = $this->lexicalMatches($text, $limit, $filters);

        if ($lexical->confident || ! $this->qualifiesForHyde($text)) {
            return $this->rankHybrid($text, $lexical, $limit, $filters);
        }

        try {
            return $this->rank([...$lexical->lists(), ...$this->hypothesisLists($text, $limit, $filters)], $limit);
        } catch (ConnectionException|RuntimeException $e) {
            Log::warning('HyDE unavailable, falling back to hybrid search', ['error' => $e->getMessage()]);

            return $this->rankHybrid($text, $lexical, $limit, $filters);
        }
    }

    public function qualifiesForHyde(string $text): bool
    {
        /** @var \IntlRuleBasedBreakIterator $boundaries */
        $boundaries = IntlBreakIterator::createWordInstance();
        $boundaries->setText($text);
        $words = 0;

        while ($boundaries->next() !== IntlBreakIterator::DONE) {
            $words += $boundaries->getRuleStatus() >= IntlBreakIterator::WORD_NONE_LIMIT ? 1 : 0;
        }

        return $words >= self::HYDE_MIN_WORDS;
    }

    public function lexicalMatches(string $text, int $limit = 50, SearchFiltersData $filters = new SearchFiltersData): LexicalMatches
    {
        $fullText = $this->trace->measure('full_text', fn () => $this->fullTextMatches($text, $limit, $filters));
        $trigram = $this->trace->measure('trigram', fn () => $this->trigramMatches($text, $limit, $filters));

        return new LexicalMatches(
            fullText: $fullText->mapWithKeys(fn (object $match) => [$match->id => (float) $match->score]),
            trigram: $trigram->mapWithKeys(fn (object $match) => [$match->id => (float) $match->score]),
            confident: (bool) $fullText->first()?->has_name_match
                || $trigram->first()?->best_similarity >= self::CONFIDENT_WORD_SIMILARITY,
        );
    }

    /**
     * @return Collection<int, float>
     */
    public function semanticScores(string $text, int $limit = 50, SearchFiltersData $filters = new SearchFiltersData): Collection
    {
        $vector = $this->queryVector($text);

        return $this->trace->measure('vector_search', fn () => $this->nearestSimilarities($vector, $limit, $filters));
    }

    /**
     * @return Collection<int, float>
     */
    public function hypothesisScores(string $document, int $limit = 50, SearchFiltersData $filters = new SearchFiltersData): Collection
    {
        $vector = $this->cachedVector($document);

        return $this->trace->measure('vector_search', fn () => $this->nearestSimilarities($vector, $limit, $filters));
    }

    /**
     * @return Collection<int, float>
     */
    public function guessedTitleScores(string $name, SearchFiltersData $filters = new SearchFiltersData): Collection
    {
        return $this->trace->measure('guessed_title', fn () => DB::transaction(function () use ($name, $filters) {
            DB::statement('SET LOCAL pg_trgm.similarity_threshold = '.self::GUESSED_NAME_SIMILARITY);

            return Title::matching($filters)
                ->selectRaw('titles.id, similarity(titles.name, ?) AS score', [$name])
                ->whereRaw('titles.name % ?', [$name])
                ->orderByDesc('score')
                ->orderByDesc('titles.popularity')
                ->limit(1)
                ->pluck('score', 'id')
                ->map(fn (mixed $score) => (float) $score);
        }));
    }

    /**
     * @param  array<int, Collection<int, float>>  $scoredLists
     * @return Collection<int, float>
     */
    public function fusedScores(array $scoredLists): Collection
    {
        $fusionMethod = $this->fusionMethod();

        return collect($scoredLists)
            ->flatMap(fn (Collection $scores) => $fusionMethod->normalize($scores)
                ->map(fn (float $score, int $titleId) => ['id' => $titleId, 'score' => $score])
                ->values())
            ->groupBy('id')
            ->map(fn (Collection $hits) => $hits->sum('score'))
            ->sortDesc();
    }

    public function fusionMethod(): FusionMethod
    {
        return FusionMethod::from(config('search.fusion'));
    }

    public function queryVector(string $text): string
    {
        return $this->cachedVector(mb_strtolower(trim($text)));
    }

    /**
     * @param  array<int, Collection<int, float>>  $scoredLists
     * @return Collection<int, int>
     */
    private function rank(array $scoredLists, int $limit): Collection
    {
        return $this->fusedScores($scoredLists)->keys()->take($limit)->values();
    }

    /**
     * @return Collection<int, int>
     */
    private function rankHybrid(string $text, LexicalMatches $lexical, int $limit, SearchFiltersData $filters): Collection
    {
        try {
            return $this->rank([...$lexical->lists(), $this->semanticScores($text, $limit, $filters)], $limit);
        } catch (ConnectionException|RuntimeException $e) {
            Log::warning('Semantic search unavailable, falling back to lexical search', ['error' => $e->getMessage()]);

            return $this->rank($lexical->lists(), $limit);
        }
    }

    /**
     * @return array<int, Collection<int, float>>
     */
    private function hypothesisLists(string $text, int $limit, SearchFiltersData $filters): array
    {
        $hypothesis = $this->documentGenerator->generate($text);

        return [
            $this->hypothesisScores($hypothesis->document, $limit, $filters),
            ...($hypothesis->title === null ? [] : [$this->guessedTitleScores($hypothesis->title, $filters)]),
        ];
    }

    /**
     * @return Collection<int, object{id: int, score: float, has_name_match: bool}>
     */
    private function fullTextMatches(string $text, int $limit, SearchFiltersData $filters): Collection
    {
        /** @var Collection<int, object{id: int, score: float, has_name_match: bool}> */
        return Title::matching($filters)
            ->join('searchable_titles', 'searchable_titles.title_id', '=', 'titles.id')
            ->selectRaw(
                "titles.id,
                ts_rank(searchable_titles.search_vector, plainto_tsquery('english', ?)) * ln(titles.popularity + exp(1)) AS score,
                bool_or(ts_filter(searchable_titles.search_vector, '{a}') @@ plainto_tsquery('english', ?)) OVER () AS has_name_match",
                [$text, $text],
            )
            ->whereRaw("searchable_titles.search_vector @@ plainto_tsquery('english', ?)", [$text])
            ->orderByDesc('score')
            ->limit($limit)
            ->toBase()
            ->get();
    }

    /**
     * @return Collection<int, object{id: int, score: float, best_similarity: float}>
     */
    private function trigramMatches(string $text, int $limit, SearchFiltersData $filters): Collection
    {
        /** @var Collection<int, object{id: int, score: float, best_similarity: float}> */
        return DB::transaction(function () use ($text, $limit, $filters) {
            DB::statement('SET LOCAL pg_trgm.word_similarity_threshold = '.self::TRIGRAM_THRESHOLD);

            return Title::matching($filters)
                ->selectRaw(
                    'titles.id,
                    word_similarity(?, titles.name) * ln(titles.popularity + exp(1)) AS score,
                    max(word_similarity(?, titles.name)) OVER () AS best_similarity',
                    [$text, $text],
                )
                ->whereRaw('? <% titles.name', [$text])
                ->orderByDesc('score')
                ->limit($limit)
                ->toBase()
                ->get();
        });
    }

    /**
     * @return Collection<int, float>
     */
    private function nearestSimilarities(string $vector, int $limit, SearchFiltersData $filters): Collection
    {
        return DB::transaction(function () use ($vector, $limit, $filters) {
            DB::statement("SET LOCAL hnsw.iterative_scan = 'strict_order'");

            return Title::matching($filters)
                ->join('title_search_embeddings as tse', 'tse.title_id', '=', 'titles.id')
                ->selectRaw('titles.id, tse.embedding <=> ?::halfvec AS distance', [$vector])
                ->orderBy('distance')
                ->limit($limit)
                ->pluck('distance', 'id')
                ->map(fn (mixed $distance) => 1 - (float) $distance);
        });
    }

    private function cachedVector(string $text): string
    {
        return Cache::remember(
            'search-embedding:'.TitleSearchEmbedding::DIMENSIONS.':'.sha1($text),
            now()->addWeek(),
            fn () => OpenAIEmbeddingService::vectorArrayToLiteral($this->trace->measure(
                'embedding',
                fn () => $this->embeddingService->embedOne($text, TitleSearchEmbedding::DIMENSIONS),
            )),
        );
    }
}

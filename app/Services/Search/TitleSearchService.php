<?php

namespace App\Services\Search;

use App\Data\DTOs\SearchFiltersData;
use App\Domain\Enums\FeatureFlag;
use App\Models\Language;
use App\Models\Title;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Laravel\Pennant\Feature;

class TitleSearchService
{
    public const QUERY_MAX_LENGTH = 200;

    private const BROWSE_RANK_LIMIT = 100;

    public function __construct(private readonly HybridSearchService $ranker) {}

    /**
     * @return Builder<Title>
     */
    public function quick(string $query, int $limit): Builder
    {
        return Title::query()->inRankedOrder($this->ranker->hybridIds($query, $limit));
    }

    /**
     * @return Builder<Title>
     */
    public function browse(SearchFiltersData $filters): Builder
    {
        return Title::query()
            ->when($filters->lang, fn (Builder $query, string $code) => $query->whereIn('language_id', Language::whereCode($code)->select('id')))
            ->when($filters->gen, fn (Builder $query, string $slug) => $query->whereHas('genres', fn (Builder $genres) => $genres->where('genres.slug', $slug)))
            ->when($filters->tag, fn (Builder $query, string $slug) => $query->whereHas('keywords', fn (Builder $keywords) => $keywords->where('keywords.slug', $slug)))
            ->when(
                $filters->q,
                fn (Builder $query, string $text) => $query->inRankedOrder($this->rankedIds($text)),
                fn (Builder $query) => $query->newestFirst(),
            );
    }

    /**
     * @return Collection<int, int>
     */
    private function rankedIds(string $text): Collection
    {
        return Feature::for('global')->active(FeatureFlag::HydeSearch)
            ? $this->ranker->hydeIds($text, self::BROWSE_RANK_LIMIT)
            : $this->ranker->hybridIds($text, self::BROWSE_RANK_LIMIT);
    }
}

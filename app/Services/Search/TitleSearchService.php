<?php

namespace App\Services\Search;

use App\Data\Contexts\ViewerContext;
use App\Data\DTOs\SearchFiltersData;
use App\Domain\Enums\FeatureFlag;
use App\Models\Language;
use App\Models\Title;
use App\Services\Catalog\TitleRelations;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Laravel\Pennant\Feature;

class TitleSearchService
{
    public const QUERY_MAX_LENGTH = 200;

    private const QUICK_LIMIT = 10;

    private const PAGE_SIZE = 30;

    private const BROWSE_RANK_LIMIT = 100;

    public function __construct(private readonly HybridSearchService $ranker) {}

    /**
     * @return Paginator<int, Title>
     */
    public function quick(string $query, ViewerContext $viewer): Paginator
    {
        return $this->onlyRanked(Title::query(), $this->ranker->hybridIds($query, self::QUICK_LIMIT + 1))
            ->with(TitleRelations::detail($viewer))
            ->simplePaginate(self::QUICK_LIMIT);
    }

    /**
     * @return Paginator<int, Title>
     */
    public function browse(SearchFiltersData $filters, ViewerContext $viewer): Paginator
    {
        return Title::query()
            ->when($filters->lang, fn (Builder $query, string $code) => $query->whereIn('language_id', Language::whereCode($code)->select('id')))
            ->when($filters->gen, fn (Builder $query, string $slug) => $query->whereHas('genres', fn (Builder $genres) => $genres->where('genres.slug', $slug)))
            ->when($filters->tag, fn (Builder $query, string $slug) => $query->whereHas('keywords', fn (Builder $keywords) => $keywords->where('keywords.slug', $slug)))
            ->when(
                $filters->q,
                fn (Builder $query, string $text) => $this->onlyRanked($query, $this->rankedIds($text)),
                fn (Builder $query) => $query->newestFirst(),
            )
            ->with(TitleRelations::detail($viewer))
            ->simplePaginate(self::PAGE_SIZE);
    }

    /**
     * @param  Builder<Title>  $query
     * @param  Collection<int, int>  $rankedIds
     * @return Builder<Title>
     */
    private function onlyRanked(Builder $query, Collection $rankedIds): Builder
    {
        return $query->whereIn('titles.id', $rankedIds)
            ->orderByRaw('array_position(?::bigint[], titles.id)', ['{'.$rankedIds->implode(',').'}']);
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

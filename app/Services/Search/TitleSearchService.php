<?php

namespace App\Services\Search;

use App\Data\Contexts\ViewerContext;
use App\Data\DTOs\SearchFiltersData;
use App\Domain\Enums\FeatureFlag;
use App\Models\Title;
use App\Services\Catalog\TitleRelations;
use Closure;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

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
        $titles = $filters->q
            ? $this->onlyRanked(Title::query(), $this->rankedIds($filters->q, $filters))
            : Title::matching($filters)->newestFirst();

        return $titles
            ->with(TitleRelations::detail($viewer))
            ->simplePaginate(self::PAGE_SIZE);
    }

    /**
     * @param  array<int|string, string|Closure>  $relations
     * @return Collection<int, Title>
     */
    public function top(SearchFiltersData $filters, int $limit, array $relations): Collection
    {
        return $this->onlyRanked(Title::query(), $this->rankedIds((string) $filters->q, $filters))
            ->with($relations)
            ->limit($limit)
            ->get();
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
    private function rankedIds(string $text, SearchFiltersData $filters): Collection
    {
        return FeatureFlag::HydeSearch->isActive()
            ? $this->ranker->hydeIds($text, self::BROWSE_RANK_LIMIT, $filters)
            : $this->ranker->hybridIds($text, self::BROWSE_RANK_LIMIT, $filters);
    }
}

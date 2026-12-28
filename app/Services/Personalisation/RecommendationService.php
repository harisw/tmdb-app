<?php

namespace App\Services\Personalisation;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\TitleSort;
use App\Models\Genre;
use App\Models\Scopes\TitleTypeScope;
use App\Models\Title;
use App\Models\UserTaste;
use App\Models\UserTitleState;
use App\Services\Catalog\TitleRelations;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RecommendationService
{
    public const ONBOARDING_ROUNDS = 8;

    private const PAGE_SIZE = 30;

    private const ONBOARDING_TITLES_PER_GENRE = 1;

    /**
     * @return Collection<int, Title>
     */
    public function onboardingTitles(int $round = 0): Collection
    {
        $row = Title::query()
            ->withoutGlobalScope(TitleTypeScope::class)
            ->select('titles.*')
            ->whereHas('embedding')
            ->sorted(TitleSort::POPULAR)
            ->limit(self::ONBOARDING_TITLES_PER_GENRE)
            ->offset($round * self::ONBOARDING_TITLES_PER_GENRE);

        return Title::perGenre($row, Genre::where('count', '>', 0)->select('id'))
            ->orderByDesc('genres.count')
            ->sorted(TitleSort::POPULAR)
            ->get()
            ->unique('id')
            ->values();
    }

    public function isPersonalisedFor(ViewerContext $viewer): bool
    {
        return $viewer->user?->taste?->taste !== null;
    }

    /**
     * @return Paginator<int, Title>|CursorPaginator<int, Title>
     */
    public function homeFeed(ViewerContext $viewer): Paginator|CursorPaginator
    {
        $taste = $viewer->user?->taste;

        return $taste?->taste !== null
            ? $this->recommendedTitles($taste, $viewer)
            : Title::with(TitleRelations::detail($viewer))->sorted(TitleSort::POPULAR)->cursorPaginate(self::PAGE_SIZE);
    }

    /**
     * @return Paginator<int, Title>
     */
    private function recommendedTitles(UserTaste $taste, ViewerContext $viewer): Paginator
    {
        return DB::transaction(function () use ($taste, $viewer): Paginator {
            DB::statement("SET LOCAL hnsw.iterative_scan = 'strict_order'");

            return Title::with(TitleRelations::detail($viewer))
                ->select('titles.*')
                ->join('title_embeddings', 'title_embeddings.title_id', '=', 'titles.id')
                ->whereNotIn('titles.id', UserTitleState::select('title_id')->where('user_id', $taste->user_id))
                ->orderByRaw('title_embeddings.embedding <=> ?::halfvec', [$taste->taste])
                ->simplePaginate(self::PAGE_SIZE);
        });
    }
}

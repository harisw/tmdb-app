<?php

namespace App\Services\Catalog;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\TitleSort;
use App\Models\Genre;
use App\Models\Keyword;
use App\Models\Language;
use App\Models\Provider;
use App\Models\Title;
use App\Models\TitleProvider;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TitleBrowseService
{
    private const PAGE_SIZE = 30;

    public function detail(Title $title, ViewerContext $viewer): Title
    {
        return $title->load(TitleRelations::detail($viewer));
    }

    /**
     * @return CursorPaginator<int, Title>
     */
    public function forGenre(Genre $genre, TitleSort $sort, ViewerContext $viewer): CursorPaginator
    {
        $members = DB::table('genre_title')->where('genre_id', $genre->id)->select('title_id');

        return $this->page(Title::whereIn('titles.id', $members), $sort, TitleRelations::card($viewer));
    }

    /**
     * @return CursorPaginator<int, Title>
     */
    public function forProvider(Provider $provider, TitleSort $sort, ViewerContext $viewer): CursorPaginator
    {
        $members = TitleProvider::where('provider_id', $provider->id)->select('title_id');

        return $this->page(Title::whereIn('titles.id', $members), $sort, TitleRelations::card($viewer));
    }

    /**
     * @return CursorPaginator<int, Title>
     */
    public function forKeyword(Keyword $keyword, ViewerContext $viewer): CursorPaginator
    {
        $members = DB::table('keyword_title')->where('keyword_id', $keyword->id)->select('title_id');

        return $this->page(Title::whereIn('titles.id', $members), TitleSort::RECENTLY_ADDED, TitleRelations::detail($viewer));
    }

    /**
     * @return CursorPaginator<int, Title>
     */
    public function forLanguage(Language $language, ViewerContext $viewer): CursorPaginator
    {
        return $this->page(Title::where('titles.language_id', $language->id), TitleSort::RECENTLY_ADDED, TitleRelations::detail($viewer));
    }

    /**
     * @param  Collection<int, Genre>  $genres
     * @return Collection<int|string, Collection<int, Title>>
     */
    public function popularByGenre(Collection $genres, ViewerContext $viewer, int $perGenre): Collection
    {
        $rows = Title::perGenre($this->rankedIds(TitleSort::POPULAR)->limit($perGenre), $genres->pluck('id'))
            ->sorted(TitleSort::POPULAR)
            ->get();

        return $this->grouped($rows, 'genre_id', TitleRelations::card($viewer));
    }

    /**
     * @param  Collection<int, Provider>  $providers
     * @return Collection<int|string, Collection<int, Title>>
     */
    public function popularByProvider(Collection $providers, ViewerContext $viewer, int $perProvider): Collection
    {
        $rows = Title::perProvider($this->rankedIds(TitleSort::POPULAR)->limit($perProvider), $providers->pluck('id'))
            ->sorted(TitleSort::POPULAR)
            ->get();

        return $this->grouped($rows, 'provider_id', TitleRelations::card($viewer));
    }

    /**
     * @return Builder<Title>
     */
    private function rankedIds(TitleSort $sort): Builder
    {
        return Title::query()->select('titles.id', $sort->column())->sorted($sort);
    }

    /**
     * @param  Builder<Title>  $titles
     * @param  array<int|string, string|Closure>  $relations
     * @return CursorPaginator<int, Title>
     */
    private function page(Builder $titles, TitleSort $sort, array $relations): CursorPaginator
    {
        $page = $titles->select('titles.id', $sort->column())->sorted($sort)->cursorPaginate(self::PAGE_SIZE);
        $loaded = $this->load($page->getCollection(), $relations);

        return $page->setCollection($page->getCollection()->map(fn (Title $row) => $loaded->get($row->id))->filter()->values());
    }

    /**
     * @param  EloquentCollection<int, Title>  $rows
     * @param  array<int|string, string|Closure>  $relations
     * @return Collection<int|string, Collection<int, Title>>
     */
    private function grouped(EloquentCollection $rows, string $key, array $relations): Collection
    {
        $loaded = $this->load($rows, $relations);

        return $rows->toBase()
            ->groupBy($key)
            ->map(fn (Collection $group) => $group->map(fn (Title $row) => $loaded->get($row->id))->filter()->values());
    }

    /**
     * @param  Collection<int, Title>  $rows
     * @param  array<int|string, string|Closure>  $relations
     * @return EloquentCollection<int, Title>
     */
    private function load(Collection $rows, array $relations): EloquentCollection
    {
        return Title::withoutGlobalScopes()
            ->with($relations)
            ->findMany($rows->pluck('id')->unique()->values())
            ->keyBy('id');
    }
}

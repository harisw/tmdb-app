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
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Support\Collection;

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
        return $genre->titles()
            ->with(TitleRelations::card($viewer))
            ->sorted($sort)
            ->cursorPaginate(self::PAGE_SIZE);
    }

    /**
     * @return CursorPaginator<int, Title>
     */
    public function forProvider(Provider $provider, TitleSort $sort, ViewerContext $viewer): CursorPaginator
    {
        return Title::query()
            ->whereIn('titles.id', TitleProvider::where('provider_id', $provider->id)->select('title_id'))
            ->with(TitleRelations::card($viewer))
            ->sorted($sort)
            ->cursorPaginate(self::PAGE_SIZE);
    }

    /**
     * @return CursorPaginator<int, Title>
     */
    public function forKeyword(Keyword $keyword, ViewerContext $viewer): CursorPaginator
    {
        return $keyword->titles()
            ->with(TitleRelations::detail($viewer))
            ->newestFirst()
            ->cursorPaginate(self::PAGE_SIZE);
    }

    /**
     * @return CursorPaginator<int, Title>
     */
    public function forLanguage(Language $language, ViewerContext $viewer): CursorPaginator
    {
        return $language->titles()
            ->with(TitleRelations::detail($viewer))
            ->newestFirst()
            ->cursorPaginate(self::PAGE_SIZE);
    }

    /**
     * @param  Collection<int, Genre>  $genres
     * @return Collection<int|string, Collection<int, Title>>
     */
    public function popularByGenre(Collection $genres, ViewerContext $viewer, int $perGenre): Collection
    {
        return Title::perGenre(Title::sorted(TitleSort::POPULAR)->limit($perGenre), $genres->pluck('id'))
            ->sorted(TitleSort::POPULAR)
            ->with(TitleRelations::card($viewer))
            ->get()
            ->toBase()
            ->groupBy('genre_id');
    }

    /**
     * @param  Collection<int, Provider>  $providers
     * @return Collection<int|string, Collection<int, Title>>
     */
    public function popularByProvider(Collection $providers, ViewerContext $viewer, int $perProvider): Collection
    {
        return Title::perProvider(Title::sorted(TitleSort::POPULAR)->limit($perProvider), $providers->pluck('id'))
            ->sorted(TitleSort::POPULAR)
            ->with(TitleRelations::card($viewer))
            ->get()
            ->toBase()
            ->groupBy('provider_id');
    }
}

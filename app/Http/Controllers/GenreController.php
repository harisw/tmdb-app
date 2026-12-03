<?php

namespace App\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\TitleSort;
use App\Http\Requests\BrowseTitlesRequest;
use App\Http\Resources\TitleResource;
use App\Models\Genre;
use App\Models\Title;
use App\Services\Catalog\TitleRelations;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class GenreController extends Controller
{
    private const ROW_SIZE = 15;

    public function index(ViewerContext $viewer): Response
    {
        $genres = Genre::query()
            ->where('count', '>', 0)
            ->orderByDesc('count')
            ->get();

        $rows = $this->mostPopularTitlesPerGenre($genres, $viewer);

        $genres = $genres
            ->filter(fn (Genre $genre) => $rows->has($genre->id))
            ->values()
            ->map(fn (Genre $genre) => [
                ...$genre->toArray(),
                'titles' => TitleResource::collection($rows[$genre->id])->resolve(),
            ]);

        return Inertia::render('AllGenres', [
            'allGenres' => $genres,
        ]);
    }

    public function show(BrowseTitlesRequest $request, Genre $genre, ViewerContext $viewer): Response
    {
        $sort = $request->sort();

        return Inertia::render('TitleByGenre', [
            'genre' => $genre,
            'titles' => TitleResource::collection(
                $genre->titles()
                    ->with(TitleRelations::card($viewer))
                    ->sorted($sort)
                    ->cursorPaginate(self::PAGINATE_SIZE)
            ),
            'sort' => $sort->value,
            'sorts' => TitleSort::options(),
        ]);
    }

    /**
     * @param  Collection<int, Genre>  $genres
     * @return Collection<int|string, Collection<int, Title>>
     */
    private function mostPopularTitlesPerGenre(Collection $genres, ViewerContext $viewer): Collection
    {
        return Title::perGenre(Title::sorted(TitleSort::POPULAR)->limit(self::ROW_SIZE), $genres->pluck('id'))
            ->sorted(TitleSort::POPULAR)
            ->with(TitleRelations::card($viewer))
            ->get()
            ->toBase()
            ->groupBy('genre_id');
    }
}

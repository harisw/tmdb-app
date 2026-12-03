<?php

namespace App\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\TitleSort;
use App\Http\Requests\BrowseTitlesRequest;
use App\Http\Resources\TitleResource;
use App\Models\Genre;
use App\Services\Catalog\TitleBrowseService;
use App\Services\Catalog\TitleRelations;
use Inertia\Inertia;
use Inertia\Response;

class GenreController extends Controller
{
    private const ROW_SIZE = 15;

    public function index(ViewerContext $viewer, TitleBrowseService $browse): Response
    {
        $genres = Genre::query()
            ->where('count', '>', 0)
            ->orderByDesc('count')
            ->get();

        $rows = $browse->popularByGenre($genres, $viewer, self::ROW_SIZE);

        return Inertia::render('AllGenres', [
            'allGenres' => $genres
                ->filter(fn (Genre $genre) => $rows->has($genre->id))
                ->values()
                ->map(fn (Genre $genre) => [
                    ...$genre->toArray(),
                    'titles' => TitleResource::collection($rows[$genre->id])->resolve(),
                ]),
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
}

<?php

namespace App\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Http\Requests\QuickSearchRequest;
use App\Http\Requests\SearchTitlesRequest;
use App\Http\Resources\TitleResource;
use App\Models\Genre;
use App\Models\Keyword;
use App\Models\Language;
use App\Services\Search\TitleSearchService;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    private const TAG_MIN_TITLES = 100;

    public function __construct(private readonly TitleSearchService $search) {}

    public function search(QuickSearchRequest $request, ViewerContext $viewer): JsonResponse
    {
        $results = $this->search->quick($request->validated('q'), $viewer);

        return response()->json([
            'hasMore' => $results->hasMorePages(),
            'results' => TitleResource::collection($results->items()),
        ]);
    }

    public function searchAll(SearchTitlesRequest $request, ViewerContext $viewer): Response
    {
        return Inertia::render('TitleSearchAll', [
            'genres' => Genre::mostUsed()->get(),
            'languages' => Language::mostUsed()->get(),
            'tags' => Keyword::mostUsed(self::TAG_MIN_TITLES)->get(),
            'titles' => $request->hasFilters()
                ? TitleResource::collection($this->search->browse($request->filters(), $viewer))
                : collect(),
        ]);
    }
}

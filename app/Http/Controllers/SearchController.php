<?php

namespace App\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\FeatureFlag;
use App\Exceptions\LlmUnavailableException;
use App\Http\Requests\AnswerSearchRequest;
use App\Http\Requests\QuickSearchRequest;
use App\Http\Requests\SearchTitlesRequest;
use App\Http\Resources\AnswerPickResource;
use App\Http\Resources\TitleResource;
use App\Models\Genre;
use App\Models\Keyword;
use App\Models\Language;
use App\Services\Search\TitleAnswerService;
use App\Services\Search\TitleSearchService;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpStatus;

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
        $filters = $request->filters();

        return Inertia::render('TitleSearchAll', [
            'filters' => $filters,
            'canAsk' => FeatureFlag::SearchAnswers->isActive(),
            'genres' => Genre::mostUsed()->get(),
            'languages' => Language::mostUsed()->get(),
            'tags' => Keyword::mostUsed(self::TAG_MIN_TITLES)->get(),
            'titles' => $request->hasFilters()
                ? TitleResource::collection($this->search->browse($filters, $viewer))
                : collect(),
        ]);
    }

    public function answer(AnswerSearchRequest $request, ViewerContext $viewer, TitleAnswerService $answers): JsonResponse
    {
        abort_unless(FeatureFlag::SearchAnswers->isActive(), HttpStatus::HTTP_NOT_FOUND);

        try {
            $answer = $answers->answer($request->filters(), $viewer);
        } catch (LlmUnavailableException) {
            abort(HttpStatus::HTTP_SERVICE_UNAVAILABLE);
        }

        return response()->json(['picks' => AnswerPickResource::collection($answer->picks)]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Http\Requests\BrowseKeywordsRequest;
use App\Http\Resources\TitleResource;
use App\Models\Keyword;
use App\Services\Catalog\TitleBrowseService;
use Inertia\Inertia;
use Inertia\Response;

class KeywordController extends Controller
{
    private const TAG_PAGE_SIZE = 50;

    public function index(BrowseKeywordsRequest $request, ViewerContext $viewer, TitleBrowseService $browse): Response
    {
        $key = $request->keyword();

        return Inertia::render('AllKeywords', [
            'tags' => Keyword::mostUsed()->offset($request->tagOffset())->take(self::TAG_PAGE_SIZE)->get(),
            'tagPageSize' => self::TAG_PAGE_SIZE,
            'selected' => $key,
            'titles' => $key ? TitleResource::collection($browse->forKeyword($key, $viewer)) : collect(),
        ]);
    }

    public function show(Keyword $keyword, ViewerContext $viewer, TitleBrowseService $browse): Response
    {
        return Inertia::render('TitleByKeyword', [
            'keyword' => $keyword,
            'titles' => TitleResource::collection($browse->forKeyword($keyword, $viewer)),
        ]);
    }
}

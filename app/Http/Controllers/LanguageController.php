<?php

namespace App\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Http\Requests\BrowseLanguageRequest;
use App\Http\Resources\TitleResource;
use App\Models\Language;
use App\Services\Catalog\TitleRelations;
use Inertia\Inertia;
use Inertia\Response;

class LanguageController extends Controller
{
    public function index(BrowseLanguageRequest $request, ViewerContext $viewer): Response
    {
        $language = $request->language();

        return Inertia::render('TitleByLanguage', [
            'languages' => Language::mostUsed()->get(),
            'selected' => $language,
            'titles' => $language
                ? TitleResource::collection(
                    $language->titles()->with(TitleRelations::detail($viewer))->newestFirst()->cursorPaginate(self::PAGINATE_SIZE)
                )
                : collect(),
        ]);
    }
}

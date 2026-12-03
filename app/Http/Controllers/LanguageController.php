<?php

namespace App\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Http\Requests\BrowseLanguageRequest;
use App\Http\Resources\TitleResource;
use App\Models\Language;
use App\Services\Catalog\TitleBrowseService;
use Inertia\Inertia;
use Inertia\Response;

class LanguageController extends Controller
{
    public function index(BrowseLanguageRequest $request, ViewerContext $viewer, TitleBrowseService $browse): Response
    {
        $language = $request->language();

        return Inertia::render('TitleByLanguage', [
            'languages' => Language::mostUsed()->get(),
            'selected' => $language,
            'titles' => $language ? TitleResource::collection($browse->forLanguage($language, $viewer)) : collect(),
        ]);
    }
}

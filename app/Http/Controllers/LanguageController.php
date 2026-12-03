<?php

namespace App\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Http\Resources\TitleResource;
use App\Models\Language;
use App\Services\Catalog\TitleRelations;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LanguageController extends Controller
{
    public function index(Request $request, ViewerContext $viewer): Response
    {
        $lang = $request->query('lang');
        $language = $lang ? Language::whereCode($lang)->first() : null;

        return Inertia::render('TitleByLanguage', [
            'languages' => Language::where('count', '>', 0)
                ->orderByDesc('count')
                ->get(),
            'selected' => $language,
            'titles' => $language
                ? TitleResource::collection(
                    $language->titles()->with(TitleRelations::detail($viewer))->newestFirst()->cursorPaginate(self::PAGINATE_SIZE)
                )
                : collect(),
        ]);
    }
}

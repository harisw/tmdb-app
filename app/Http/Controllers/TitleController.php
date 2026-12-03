<?php

namespace App\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Http\Resources\TitleResource;
use App\Models\Title;
use App\Services\Catalog\TitleRelations;
use Illuminate\Http\JsonResponse;

class TitleController extends Controller
{
    public function show(Title $title, ViewerContext $viewer): JsonResponse
    {
        $title->load(TitleRelations::detail($viewer));

        return response()->json([
            'title' => new TitleResource($title),
        ]);
    }
}

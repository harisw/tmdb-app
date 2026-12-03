<?php

namespace App\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Http\Resources\TitleResource;
use App\Models\Title;
use App\Services\Catalog\TitleBrowseService;
use App\Services\KnowledgeGraph\GraphService;
use Illuminate\Http\JsonResponse;

class TitleController extends Controller
{
    private const SIMILAR_LIMIT = 12;

    public function show(Title $title, ViewerContext $viewer, TitleBrowseService $catalog): JsonResponse
    {
        return response()->json([
            'title' => new TitleResource($catalog->detail($title, $viewer)),
        ]);
    }

    public function similar(Title $title, ViewerContext $viewer, GraphService $graph): JsonResponse
    {
        return response()->json([
            'titles' => TitleResource::collection($graph->similarTo($title, $viewer, self::SIMILAR_LIMIT)),
        ]);
    }
}

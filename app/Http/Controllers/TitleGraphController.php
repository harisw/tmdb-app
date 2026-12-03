<?php

namespace App\Http\Controllers;

use App\Http\Requests\GraphNeighboursRequest;
use App\Http\Requests\TitleGraphRequest;
use App\Http\Resources\GraphLinkResource;
use App\Http\Resources\GraphNodeResource;
use App\Services\KnowledgeGraph\ConstellationService;
use App\Services\KnowledgeGraph\GraphService;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class TitleGraphController extends Controller
{
    private const LIMIT = 8;

    public function index(TitleGraphRequest $request, ConstellationService $constellations): Response
    {
        $slug = $request->slug();

        return Inertia::render('TitleGraph', [
            'slug' => $slug,
            'trail' => $request->trail(),
            'starts' => $slug ? [] : GraphNodeResource::collection($constellations->seeds())->resolve(),
        ]);
    }

    public function neighbors(GraphNeighboursRequest $request, GraphService $graph): JsonResponse
    {
        $neighbourhood = $graph->neighbourhood($request->slug(), self::LIMIT);

        return response()->json([
            'node' => GraphNodeResource::make($neighbourhood->root)->resolve(),
            'nodes' => GraphNodeResource::collection($neighbourhood->neighbours)->resolve(),
            'links' => GraphLinkResource::collection($neighbourhood->neighbours)->resolve(),
        ]);
    }
}

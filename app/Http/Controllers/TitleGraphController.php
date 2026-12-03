<?php

namespace App\Http\Controllers;

use App\Http\Requests\TitleGraphRequest;
use App\Http\Resources\GraphLinkResource;
use App\Http\Resources\GraphNodeResource;
use App\Services\KnowledgeGraph\ConstellationService;
use App\Services\KnowledgeGraph\GraphService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TitleGraphController extends Controller
{
    private const LIMIT = 8;

    /**
     * The Inertia explorer page. Keyed by the ?title_slug= query param rather
     * than a path segment so traversal can re-point the same page at whichever
     * title the user drills into (shareable, reflected in the URL).
     */
    public function index(TitleGraphRequest $request, ConstellationService $constellations): Response
    {
        $slug = $request->slug();

        return Inertia::render('TitleGraph', [
            'slug' => $slug,
            'trail' => $request->trail(),
            'starts' => $slug ? [] : GraphNodeResource::collection($constellations->seeds())->resolve(),
        ]);
    }

    /**
     * One level of neighbours for a title, as {node, nodes, links}. Called on
     * initial load and again for each node the user expands.
     */
    public function neighbors(Request $request, GraphService $graph): JsonResponse
    {
        $request->validate(['title_slug' => ['required', 'string']]);

        $title = $graph->root($request->query('title_slug'));
        $neighbours = $graph->neighbours($title, self::LIMIT);

        return response()->json([
            'node' => GraphNodeResource::make($title)->resolve(),
            'nodes' => GraphNodeResource::collection($neighbours)->resolve(),
            'links' => GraphLinkResource::collection($neighbours)->resolve(),
        ]);
    }
}

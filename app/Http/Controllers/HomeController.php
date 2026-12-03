<?php

namespace App\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Http\Resources\TitleResource;
use App\Services\KnowledgeGraph\ConstellationService;
use App\Services\Personalisation\RecommendationService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(Request $request, ViewerContext $viewer, ConstellationService $constellations, RecommendationService $recommendations): Response
    {
        $seedIndex = $request->validate([
            'seed' => ['nullable', 'integer', 'min:0', 'max:'.(ConstellationService::SEED_POOL - 1)],
        ])['seed'] ?? 0;

        return Inertia::render('Home', [
            'titles' => TitleResource::collection($recommendations->homeFeed($viewer, self::PAGINATE_SIZE)),
            'personalised' => $recommendations->isPersonalisedFor($viewer),
            'constellation' => Inertia::defer(fn () => $constellations->build($viewer, (int) $seedIndex)),
        ]);
    }
}

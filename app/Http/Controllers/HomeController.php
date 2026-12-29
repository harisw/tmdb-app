<?php

namespace App\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\FeatureFlag;
use App\Http\Requests\HomeFeedRequest;
use App\Http\Resources\TitleResource;
use App\Services\KnowledgeGraph\ConstellationService;
use App\Services\Personalisation\RecommendationService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(HomeFeedRequest $request, ViewerContext $viewer, ConstellationService $constellations, RecommendationService $recommendations): Response
    {
        return Inertia::render('Home', [
            'titles' => TitleResource::collection($recommendations->homeFeed($viewer)),
            'canAsk' => FeatureFlag::SearchAnswers->isActive(),
            'personalised' => $recommendations->isPersonalisedFor($viewer),
            'constellation' => Inertia::defer(fn () => $constellations->build($viewer, $request->seed())),
        ]);
    }
}

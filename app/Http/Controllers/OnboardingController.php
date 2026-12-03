<?php

namespace App\Http\Controllers;

use App\Http\Requests\OnboardingRequest;
use App\Http\Requests\OnboardingRoundRequest;
use App\Http\Resources\TitleResource;
use App\Services\Personalisation\OnboardingService;
use App\Services\Personalisation\RecommendationService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    public function show(OnboardingRoundRequest $request, RecommendationService $recommendations): Response
    {
        $round = $request->round();

        return Inertia::render('Onboarding', [
            'titles' => Inertia::defer(fn () => TitleResource::collection($recommendations->onboardingTitles($round))),
            'round' => $round,
            'minPicks' => OnboardingRequest::MIN_PICKS,
            'maxPicks' => OnboardingRequest::MAX_PICKS,
        ]);
    }

    public function store(OnboardingRequest $request, OnboardingService $onboarding): RedirectResponse
    {
        $onboarding->complete($request->user(), $request->validated('title_ids'));

        return redirect('/');
    }
}

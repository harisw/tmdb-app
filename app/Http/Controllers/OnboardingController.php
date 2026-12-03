<?php

namespace App\Http\Controllers;

use App\Http\Requests\OnboardingRequest;
use App\Http\Resources\TitleResource;
use App\Services\Personalisation\OnboardingService;
use App\Services\Personalisation\RecommendationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    public function show(Request $request, RecommendationService $recommendations): Response
    {
        $round = max(0, $request->integer('round')) % RecommendationService::ONBOARDING_ROUNDS;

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

<?php

namespace App\Http\Controllers;

use App\Domain\Enums\FeatureFlag;
use App\Http\Requests\UpdateFeatureFlagRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class FeatureFlagController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/FeatureFlags', [
            'flags' => collect(FeatureFlag::cases())->map(fn (FeatureFlag $flag) => [
                'key' => $flag->value,
                'label' => $flag->label(),
                'description' => $flag->description(),
                'active' => $flag->isActive(),
            ])->all(),
        ]);
    }

    public function update(UpdateFeatureFlagRequest $request, FeatureFlag $flag): RedirectResponse
    {
        $flag->setActive($request->active());

        return back()->with(
            'message',
            "{$flag->label()} ".($request->active() ? 'enabled' : 'disabled').'.'
        );
    }
}

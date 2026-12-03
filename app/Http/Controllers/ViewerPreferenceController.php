<?php

namespace App\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Http\Requests\UpdateViewerPreferencesRequest;
use App\Services\Accounts\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cookie;

class ViewerPreferenceController extends Controller
{
    private const COOKIE_MINUTES = 60 * 24 * 365;

    public function update(UpdateViewerPreferencesRequest $request, UserService $users): RedirectResponse
    {
        if ($request->has('title_type')) {
            $this->remember(ViewerContext::TITLE_TYPE_COOKIE, $request->validated('title_type'));
        }

        if ($request->has('country')) {
            if ($request->user()) {
                $users->updateCountry($request->user(), $request->validated('country'));
            } else {
                $this->remember(ViewerContext::COUNTRY_COOKIE, $request->validated('country'));
            }
        }

        return back();
    }

    private function remember(string $cookie, ?string $value): void
    {
        Cookie::queue($value === null ? Cookie::forget($cookie) : Cookie::make($cookie, $value, self::COOKIE_MINUTES));
    }
}

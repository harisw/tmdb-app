<?php

namespace App\Http\Middleware;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\TitleType;
use App\Models\Country;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveViewerContext
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        app()->instance(ViewerContext::class, $this->resolve($request));

        return $next($request);
    }

    private function resolve(Request $request): ViewerContext
    {
        $user = $request->user();
        $guestIso2 = $request->cookie(ViewerContext::COUNTRY_COOKIE);
        $country = $user->country ?? (is_string($guestIso2) ? Country::firstWhere('iso2', $guestIso2) : null);

        return new ViewerContext(
            user: $user,
            titleType: TitleType::tryFrom((string) $request->cookie(ViewerContext::TITLE_TYPE_COOKIE)),
            countryId: $country?->id,
            countryIso2: $country?->iso2,
        );
    }
}

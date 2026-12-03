<?php

namespace App\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\TitleSort;
use App\Http\Requests\BrowseTitlesRequest;
use App\Http\Resources\TitleResource;
use App\Models\Provider;
use App\Services\Catalog\TitleBrowseService;
use App\Services\Catalog\TitleRelations;
use Inertia\Inertia;
use Inertia\Response;

class ProviderController extends Controller
{
    private const ROW_SIZE = 15;

    private const FEATURED_COUNT = 6;

    public function index(ViewerContext $viewer, TitleBrowseService $browse): Response
    {
        $providers = Provider::query()
            ->where('count', '>', 0)
            ->orderByDesc('count')
            ->orderBy('name')
            ->get(['id', 'slug', 'name', 'img_logo', 'count']);

        $featured = $providers->take(self::FEATURED_COUNT);
        $rows = $browse->popularByProvider($featured, $viewer, self::ROW_SIZE);

        return Inertia::render('AllProviders', [
            'allProviders' => $providers,
            'featuredProviders' => $featured
                ->filter(fn (Provider $provider) => $rows->get($provider->id)?->isNotEmpty())
                ->values()
                ->map(fn (Provider $provider) => [
                    ...$provider->toArray(),
                    'titles' => TitleResource::collection($rows[$provider->id])->resolve(),
                ]),
        ]);
    }

    public function show(BrowseTitlesRequest $request, Provider $provider, ViewerContext $viewer, TitleBrowseService $browse): Response
    {
        $sort = $request->sort();

        return Inertia::render('TitleByProvider', [
            'provider' => $provider,
            'titles' => TitleResource::collection(
                $browse->onProvider($provider)
                    ->with(TitleRelations::card($viewer))
                    ->sorted($sort)
                    ->cursorPaginate(self::PAGINATE_SIZE)
            ),
            'sort' => $sort->value,
            'sorts' => TitleSort::options(),
        ]);
    }
}

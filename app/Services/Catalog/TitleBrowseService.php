<?php

namespace App\Services\Catalog;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\TitleSort;
use App\Models\Genre;
use App\Models\Provider;
use App\Models\Title;
use App\Models\TitleProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TitleBrowseService
{
    /**
     * @param  Collection<int, Genre>  $genres
     * @return Collection<int|string, Collection<int, Title>>
     */
    public function popularByGenre(Collection $genres, ViewerContext $viewer, int $perGenre): Collection
    {
        return Title::perGenre(Title::sorted(TitleSort::POPULAR)->limit($perGenre), $genres->pluck('id'))
            ->sorted(TitleSort::POPULAR)
            ->with(TitleRelations::card($viewer))
            ->get()
            ->toBase()
            ->groupBy('genre_id');
    }

    /**
     * @param  Collection<int, Provider>  $providers
     * @return Collection<int, Collection<int, Title>>
     */
    public function popularByProvider(Collection $providers, ViewerContext $viewer, int $perProvider): Collection
    {
        return $providers->toBase()->mapWithKeys(fn (Provider $provider) => [
            $provider->id => $this->onProvider($provider)
                ->with(TitleRelations::card($viewer))
                ->sorted(TitleSort::POPULAR)
                ->limit($perProvider)
                ->get()
                ->toBase(),
        ]);
    }

    /**
     * @return Builder<Title>
     */
    public function onProvider(Provider $provider): Builder
    {
        return Title::query()->whereIn('titles.id', TitleProvider::where('provider_id', $provider->id)->select('title_id'));
    }
}

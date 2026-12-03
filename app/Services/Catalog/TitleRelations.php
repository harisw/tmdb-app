<?php

namespace App\Services\Catalog;

use App\Data\Contexts\ViewerContext;
use App\Models\Title;
use App\Models\TitleProvider;
use Closure;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TitleRelations
{
    /**
     * @return array<int|string, string|Closure>
     */
    public static function card(ViewerContext $viewer): array
    {
        return [
            'genres' => fn (BelongsToMany $query) => $query->select(['genres.id', 'genres.slug', 'genres.name']),
            ...self::forViewer($viewer),
        ];
    }

    /**
     * @return array<int|string, string|Closure>
     */
    public static function detail(ViewerContext $viewer): array
    {
        return ['genres', 'keywords', ...self::forViewer($viewer)];
    }

    /**
     * @return array<string, Closure>
     */
    private static function forViewer(ViewerContext $viewer): array
    {
        $relations = [
            'titleProviders' => fn (HasMany $query) => self::providersIn($query, $viewer->countryId),
        ];

        if ($viewer->user) {
            $relations['userState'] = fn (HasOne $query) => $query->where('user_id', $viewer->user->id);
        }

        return $relations;
    }

    /**
     * @param  HasMany<TitleProvider, Title>  $query
     * @return HasMany<TitleProvider, Title>
     */
    private static function providersIn(HasMany $query, ?int $countryId): HasMany
    {
        if ($countryId) {
            $query->where('country_id', $countryId);
        }

        return $query->with('provider')->uniqueByProvider();
    }
}

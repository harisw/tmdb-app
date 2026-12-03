<?php

namespace App\Models\Scopes;

use App\Data\Contexts\ViewerContext;
use App\Models\Title;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * @implements Scope<Title>
 */
class AvoidedKeywordScope implements Scope
{
    /**
     * @param  Builder<covariant Title>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $keywordIds = ViewerContext::current()?->avoidedKeywordIds() ?? [];

        if ($keywordIds === []) {
            return;
        }

        $builder->whereNotExists(fn (QueryBuilder $query) => $query
            ->selectRaw('1')
            ->from('keyword_title')
            ->whereColumn('keyword_title.title_id', 'titles.id')
            ->whereIn('keyword_title.keyword_id', $keywordIds));
    }
}

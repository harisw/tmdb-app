<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait HasTitleCount
{
    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeMostUsed(Builder $query, int $minTitles = 1): Builder
    {
        return $query->where('count', '>=', $minTitles)
            ->orderByDesc('count')
            ->orderBy('name');
    }
}

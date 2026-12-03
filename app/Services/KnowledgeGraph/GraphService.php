<?php

namespace App\Services\KnowledgeGraph;

use App\Models\Title;
use Illuminate\Database\Eloquent\Collection;

class GraphService
{
    public function root(string $slug): Title
    {
        return Title::withoutGlobalScopes()->where('slug', $slug)->firstOrFail();
    }

    /**
     * @return Collection<int, Title>
     */
    public function neighbours(Title $title, int $limit): Collection
    {
        return $title->similarTitles()
            ->select(['titles.id', 'slug', 'name', 'poster_path', 'release_date', 'rating', 'type'])
            ->wherePivot('score', '>=', config('features.knowledge_graph.min_score'))
            ->limit($limit)
            ->get();
    }
}

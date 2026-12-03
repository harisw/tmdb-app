<?php

namespace App\Services\KnowledgeGraph;

use App\Data\Contexts\ViewerContext;
use App\Data\DTOs\KnowledgeGraph\Neighbourhood;
use App\Models\Title;
use App\Models\TitleSimilarity;
use App\Services\Catalog\TitleRelations;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class GraphService
{
    public function neighbourhood(string $slug, int $limit): Neighbourhood
    {
        $root = Title::withoutGlobalScopes()->where('slug', $slug)->firstOrFail();

        return new Neighbourhood($root, $this->strongNeighbours($root)
            ->select(['titles.id', 'slug', 'name', 'poster_path', 'release_date', 'rating', 'type'])
            ->limit($limit)
            ->get());
    }

    /**
     * @return Collection<int, Title>
     */
    public function similarTo(Title $title, ViewerContext $viewer, int $limit): Collection
    {
        return $this->strongNeighbours($title)
            ->select([
                'titles.id', 'name', 'slug', 'type', 'rating', 'release_date',
                'runtime', 'backdrop_path', 'poster_path', 'overview',
            ])
            ->with(TitleRelations::detail($viewer))
            ->limit($limit)
            ->get();
    }

    /**
     * @return BelongsToMany<Title, Title, TitleSimilarity>
     */
    private function strongNeighbours(Title $title): BelongsToMany
    {
        return $title->similarTitles()->wherePivot('score', '>=', config('features.knowledge_graph.min_score'));
    }
}

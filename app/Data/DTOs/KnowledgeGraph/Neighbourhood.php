<?php

namespace App\Data\DTOs\KnowledgeGraph;

use App\Models\Title;
use Illuminate\Database\Eloquent\Collection;

readonly class Neighbourhood
{
    /**
     * @param  Collection<int, Title>  $neighbours
     */
    public function __construct(
        public Title $root,
        public Collection $neighbours,
    ) {}
}

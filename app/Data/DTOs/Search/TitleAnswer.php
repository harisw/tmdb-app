<?php

namespace App\Data\DTOs\Search;

use App\Models\Title;
use Illuminate\Support\Collection;

readonly class TitleAnswer
{
    /**
     * @param  Collection<int, Title>  $candidates
     * @param  Collection<int, AnswerPick>  $picks
     */
    public function __construct(
        public Collection $candidates,
        public Collection $picks,
    ) {}
}

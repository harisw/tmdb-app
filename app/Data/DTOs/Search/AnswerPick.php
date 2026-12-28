<?php

namespace App\Data\DTOs\Search;

use App\Models\Title;

readonly class AnswerPick
{
    public function __construct(
        public Title $title,
        public string $evidence,
        public string $reason,
    ) {}
}

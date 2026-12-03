<?php

namespace App\Http\Resources;

use App\Models\Title;
use App\Models\TitleSimilarity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Title
 *
 * @property TitleSimilarity $pivot
 */
class GraphLinkResource extends JsonResource
{
    /**
     * @return array{source: int, target: int, score: float, reasons: mixed}
     */
    public function toArray(Request $request): array
    {
        return [
            'source' => $this->pivot->title_id,
            'target' => $this->id,
            'score' => round($this->pivot->score, 3),
            'reasons' => $this->pivot->reasons,
        ];
    }
}

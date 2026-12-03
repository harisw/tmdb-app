<?php

namespace App\Http\Resources;

use App\Models\Title;
use App\Services\Catalog\TmdbImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Title
 */
class GraphNodeResource extends JsonResource
{
    /**
     * @return array{id: int, slug: string, name: string, poster_path: string, year: ?string, rating: mixed, type: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'poster_path' => TmdbImage::poster($this->poster_path),
            'year' => $this->release_date?->format('Y'),
            'rating' => $this->rating,
            'type' => $this->type->value,
        ];
    }
}

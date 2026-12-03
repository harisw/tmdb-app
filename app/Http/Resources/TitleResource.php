<?php

namespace App\Http\Resources;

use App\Domain\Enums\TitleType;
use App\Models\Title;
use App\Services\Catalog\TmdbImage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Title
 */
class TitleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'type' => $this->type,
            'rating' => $this->rating,
            'release_date' => $this->release_date?->format('Y'),
            'runtime' => $this->formattedRuntime(),
            'overview' => $this->overview,
            'backdrop_path' => TmdbImage::backdrop($this->backdrop_path),
            'poster_path' => TmdbImage::poster($this->poster_path),
            'genres' => $this->whenLoaded('genres'),
            'keywords' => $this->whenLoaded('keywords'),
            'title_providers' => $this->whenLoaded('titleProviders'),
            'user_state' => $this->relationLoaded('userState') && $this->userState
                ? (new UserTitleStateResource($this->userState))->resolve($request)
                : null,
        ];
    }

    private function formattedRuntime(): ?string
    {
        if ($this->type !== TitleType::MOVIE || ! $this->runtime) {
            return null;
        }

        $hours = intdiv($this->runtime, 60);
        $minutes = $this->runtime % 60;

        return ($hours > 0 ? "{$hours}h" : '').($minutes > 0 || $hours === 0 ? "{$minutes}m" : '');
    }
}

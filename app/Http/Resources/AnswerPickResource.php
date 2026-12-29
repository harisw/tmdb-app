<?php

namespace App\Http\Resources;

use App\Data\DTOs\Search\AnswerPick;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AnswerPick
 */
class AnswerPickResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'title' => new TitleResource($this->title),
            'reason' => $this->reason,
        ];
    }
}

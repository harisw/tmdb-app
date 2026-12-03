<?php

namespace App\Http\Requests;

use App\Services\KnowledgeGraph\ConstellationService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class HomeFeedRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'seed' => ['nullable', 'integer', 'min:0', 'max:'.(ConstellationService::SEED_POOL - 1)],
        ];
    }

    public function seed(): int
    {
        return (int) $this->validated('seed', 0);
    }
}

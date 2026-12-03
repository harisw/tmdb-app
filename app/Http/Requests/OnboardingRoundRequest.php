<?php

namespace App\Http\Requests;

use App\Services\Personalisation\RecommendationService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class OnboardingRoundRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'round' => ['nullable', 'integer'],
        ];
    }

    public function round(): int
    {
        return max(0, $this->integer('round')) % RecommendationService::ONBOARDING_ROUNDS;
    }
}

<?php

namespace App\Http\Requests;

use App\Domain\Enums\TitleType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateViewerPreferencesRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title_type' => ['sometimes', 'nullable', Rule::enum(TitleType::class)],
            'country' => ['sometimes', $this->user() ? 'required' : 'nullable', 'string', 'exists:countries,iso2'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tag_query' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function tagQuery(): string
    {
        return trim((string) $this->validated('tag_query', ''));
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Keyword;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BrowseKeywordsRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tag' => ['nullable', 'string', 'max:255'],
            'tagOffset' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function keyword(): ?Keyword
    {
        $slug = $this->validated('tag');

        return $slug ? Keyword::firstWhere('slug', $slug) : null;
    }

    public function tagOffset(): int
    {
        return (int) $this->validated('tagOffset', 0);
    }
}

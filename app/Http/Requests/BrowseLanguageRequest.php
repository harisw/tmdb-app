<?php

namespace App\Http\Requests;

use App\Models\Language;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BrowseLanguageRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'lang' => ['nullable', 'string', 'max:10'],
        ];
    }

    public function language(): ?Language
    {
        $code = $this->validated('lang');

        return $code ? Language::firstWhere('code', $code) : null;
    }
}

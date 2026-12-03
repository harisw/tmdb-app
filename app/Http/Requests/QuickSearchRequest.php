<?php

namespace App\Http\Requests;

use App\Services\Search\TitleSearchService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class QuickSearchRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['required', 'string', 'max:'.TitleSearchService::QUERY_MAX_LENGTH],
        ];
    }
}

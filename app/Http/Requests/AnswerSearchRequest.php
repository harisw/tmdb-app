<?php

namespace App\Http\Requests;

use App\Services\Search\TitleSearchService;
use Illuminate\Contracts\Validation\ValidationRule;

class AnswerSearchRequest extends SearchTitlesRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'q' => ['required', 'string', 'max:'.TitleSearchService::QUERY_MAX_LENGTH],
        ];
    }
}

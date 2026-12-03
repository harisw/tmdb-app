<?php

namespace App\Http\Requests;

use App\Data\DTOs\SearchFiltersData;
use App\Services\Search\TitleSearchService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SearchTitlesRequest extends FormRequest
{
    private const FILTERS = ['q', 'lang', 'gen', 'tag'];

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:'.TitleSearchService::QUERY_MAX_LENGTH],
            'lang' => ['nullable', 'string', 'max:255'],
            'gen' => ['nullable', 'string', 'max:255'],
            'tag' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function hasFilters(): bool
    {
        return $this->hasAny(self::FILTERS);
    }

    public function filters(): SearchFiltersData
    {
        return SearchFiltersData::from($this->validated());
    }
}

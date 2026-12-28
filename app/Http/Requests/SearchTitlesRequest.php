<?php

namespace App\Http\Requests;

use App\Data\DTOs\SearchFiltersData;
use App\Services\Search\TitleSearchService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SearchTitlesRequest extends FormRequest
{
    private const FILTERS = ['q', 'lang', 'gen', 'tag'];

    private const MAX_FILTER_VALUES = 20;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:'.TitleSearchService::QUERY_MAX_LENGTH],
            'lang' => ['array', 'max:'.self::MAX_FILTER_VALUES],
            'gen' => ['array', 'max:'.self::MAX_FILTER_VALUES],
            'tag' => ['array', 'max:'.self::MAX_FILTER_VALUES],
            'lang.*' => ['string', 'max:255'],
            'gen.*' => ['string', 'max:255'],
            'tag.*' => ['string', 'max:255'],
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

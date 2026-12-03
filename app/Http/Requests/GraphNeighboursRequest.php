<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GraphNeighboursRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title_slug' => ['required', 'string'],
        ];
    }

    public function slug(): string
    {
        return $this->validated('title_slug');
    }
}

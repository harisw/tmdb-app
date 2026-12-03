<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class TitleGraphRequest extends FormRequest
{
    private const TRAIL_LIMIT = 20;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    public function slug(): ?string
    {
        $slug = $this->query('title_slug');

        return is_string($slug) && $slug !== '' ? $slug : null;
    }

    /**
     * @return list<string>
     */
    public function trail(): array
    {
        $slug = $this->slug();
        $trail = $this->query('trail');

        if ($slug === null || ! is_string($trail)) {
            return [];
        }

        return Str::of($trail)
            ->explode(',')
            ->map(fn (string $part) => trim($part))
            ->filter()
            ->reject(fn (string $part) => $part === $slug)
            ->unique()
            ->take(self::TRAIL_LIMIT)
            ->values()
            ->all();
    }
}

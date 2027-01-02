<?php

namespace App\Services\Ingestion;

use Illuminate\Support\Str;

class NameSlugger
{
    public static function slug(string $name): string
    {
        return Str::slug($name) ?: Str::slug(Str::transliterate($name));
    }
}

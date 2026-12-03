<?php

namespace App\Services\Catalog;

class TmdbImage
{
    public const POSTER_SIZE = 'w300';

    public const BACKDROP_SIZE = 'w1280';

    private const POSTER_PLACEHOLDER = '/poster-placeholder.svg';

    private const BACKDROP_PLACEHOLDER = '/backdrop-placeholder.svg';

    public static function poster(?string $path): string
    {
        return $path ? self::url(self::POSTER_SIZE, $path) : self::POSTER_PLACEHOLDER;
    }

    public static function backdrop(?string $path): string
    {
        return $path ? self::url(self::BACKDROP_SIZE, $path) : self::BACKDROP_PLACEHOLDER;
    }

    public static function url(string $size, string $path): string
    {
        return config('services.tmdb.img_url').$size.$path;
    }
}

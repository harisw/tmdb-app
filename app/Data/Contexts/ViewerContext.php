<?php

namespace App\Data\Contexts;

use App\Domain\Enums\TitleType;
use App\Models\User;

readonly class ViewerContext
{
    public const TITLE_TYPE_COOKIE = 'title_type';

    public const COUNTRY_COOKIE = 'country';

    public function __construct(
        public ?User $user = null,
        public ?TitleType $titleType = null,
        public ?int $countryId = null,
        public ?string $countryIso2 = null,
    ) {}

    public static function current(): ?self
    {
        return app()->bound(self::class) ? app(self::class) : null;
    }

    /**
     * @return list<int>
     */
    public function avoidedKeywordIds(): array
    {
        return $this->user?->avoidedKeywordIds() ?? [];
    }
}

<?php

namespace App\Data\DTOs;

use Laravel\Socialite\Two\User as SocialiteUser;
use Spatie\LaravelData\Data;

class GoogleUserData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly string $google_id,
        public readonly string $google_token,
        public readonly bool $email_verified = false,
    ) {}

    public static function fromSocialite(SocialiteUser $user): self
    {
        return new self(
            name: $user->getName(),
            email: $user->getEmail(),
            google_id: $user->getId(),
            google_token: $user->token,
            email_verified: ($user->getRaw()['email_verified'] ?? false) === true,
        );
    }
}

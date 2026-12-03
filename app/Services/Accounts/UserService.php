<?php

namespace App\Services\Accounts;

use App\Data\DTOs\GoogleUserData;
use App\Data\DTOs\RegisterUserData;
use App\Models\Country;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserService
{
    public function register(RegisterUserData $data): User
    {
        $user = User::create([
            ...$this->buildBaseAttributes($this->getUniqueUsername()),
            'name' => explode('@', $data->email)[0],
            'email' => $data->email,
            'password' => Hash::make($data->password),
            'country_id' => Country::where('iso2', $data->country_iso2)->first()->id,
        ]);

        event(new Registered($user));

        return $user;
    }

    public function signInWithGoogle(GoogleUserData $data): User
    {
        $user = User::where('google_id', $data->google_id)->first()
            ?? User::where('email', $data->email)->first();

        return $user ? $this->linkGoogleAccount($user, $data) : $this->createFromGoogle($data);
    }

    public function resetPassword(User $user, string $password): void
    {
        $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
        ])->save();

        event(new PasswordReset($user));
    }

    public function updateCountry(User $user, string $iso2): void
    {
        $user->update(['country_id' => Country::where('iso2', $iso2)->value('id')]);
    }

    public function updateProfile(User $user, string $username, string $countryIso2, string $avatarStyle): void
    {
        $user->username = $username;
        $user->country_id = Country::where('iso2', $countryIso2)->value('id');
        $user->extra_attributes->set('avatar.style', $avatarStyle);
        $user->extra_attributes->set('avatar.seed', $username);
        $user->save();
    }

    private function createFromGoogle(GoogleUserData $data): User
    {
        return User::forceCreate([
            ...$this->buildBaseAttributes($this->getUniqueUsername()),
            'name' => $data->name,
            'email' => $data->email,
            'google_id' => $data->google_id,
            'google_token' => $data->google_token,
            'email_verified_at' => now(),
        ]);
    }

    private function linkGoogleAccount(User $user, GoogleUserData $data): User
    {
        $user->forceFill([
            'google_id' => $data->google_id,
            'google_token' => $data->google_token,
        ]);

        if (! $user->hasVerifiedEmail() && Str::lower($user->email) === Str::lower($data->email)) {
            $user->forceFill([
                'password' => Hash::make(Str::random(64)),
                'email_verified_at' => now(),
            ]);
        }

        $user->save();

        return $user;
    }

    /**
     * @return array{username: string, extra_attributes: array{avatar: array{seed: string, style: string}}}
     */
    private function buildBaseAttributes(string $username): array
    {
        return [
            'username' => $username,
            'extra_attributes' => [
                'avatar' => [
                    'seed' => $username,
                    'style' => AvatarService::getRandomStyle(),
                ],
            ],
        ];
    }

    private function getUniqueUsername(): string
    {
        // The generator draws from a fixed adjective/noun list, so on a fresh
        // database it could otherwise hand a new signup the reserved admin name
        // by chance.
        $reserved = array_filter([config('app.admin_username')]);

        do {
            $newUsername = $this->randomUsername();
        } while (in_array($newUsername, $reserved, true) || User::where('username', $newUsername)->exists());

        return $newUsername;
    }

    private function randomUsername(): string
    {
        $adjectives = config('usernames.adjectives');
        $characters = config('usernames.characters');

        return $adjectives[array_rand($adjectives)].$characters[array_rand($characters)].random_int(10, 100);
    }
}

<?php

namespace Tests\Feature\Service\Accounts;

use App\Data\DTOs\GoogleUserData;
use App\Data\DTOs\RegisterUserData;
use App\Models\Country;
use App\Models\User;
use App\Services\Accounts\UserService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_update_profile_saves_the_username_country_and_avatar(): void
    {
        $user = User::factory()->create();
        $country = Country::factory()->create();

        app(UserService::class)->updateProfile($user, username: 'newname', countryIso2: $country->iso2, avatarStyle: 'pixel-art');

        $user->refresh();
        $this->assertSame('newname', $user->username);
        $this->assertSame($country->id, $user->country_id);
        $this->assertSame('pixel-art', $user->extra_attributes->get('avatar.style'));
        $this->assertSame('newname', $user->extra_attributes->get('avatar.seed'));
    }

    public function test_register_creates_the_user_in_their_country_and_announces_it(): void
    {
        Event::fake([Registered::class]);
        $country = Country::factory()->create();

        $user = app(UserService::class)->register(RegisterUserData::from([
            'email' => 'new@example.com',
            'password' => 'secret-password',
            'country' => $country->iso2,
        ]));

        $this->assertSame($country->id, $user->country_id);
        $this->assertTrue(Hash::check('secret-password', $user->password));
        Event::assertDispatched(Registered::class, fn (Registered $event) => $event->user->is($user));
    }

    public function test_sign_in_with_google_finds_by_google_id_then_email_before_creating(): void
    {
        $byGoogleId = User::factory()->create(['google_id' => 'google-1']);
        $byEmail = User::factory()->create(['email' => 'linked@example.com']);
        $users = app(UserService::class);

        $this->assertTrue($users->signInWithGoogle($this->google('google-1', 'other@example.com'))->is($byGoogleId));
        $this->assertTrue($users->signInWithGoogle($this->google('google-2', 'linked@example.com'))->is($byEmail));
        $this->assertSame('google-2', $byEmail->fresh()->google_id);

        $created = $users->signInWithGoogle($this->google('google-3', 'fresh@example.com'));
        $this->assertSame(3, User::count());
        $this->assertTrue($created->hasVerifiedEmail());
    }

    public function test_reset_password_rotates_the_remember_token_and_announces_it(): void
    {
        Event::fake([PasswordReset::class]);
        $user = User::factory()->create(['remember_token' => 'old-token']);

        app(UserService::class)->resetPassword($user, 'brand-new-password');

        $user->refresh();
        $this->assertTrue(Hash::check('brand-new-password', $user->password));
        $this->assertNotSame('old-token', $user->remember_token);
        Event::assertDispatched(PasswordReset::class);
    }

    private function google(string $googleId, string $email): GoogleUserData
    {
        return new GoogleUserData(name: 'Google Person', email: $email, google_id: $googleId, google_token: 'token', email_verified: true);
    }
}

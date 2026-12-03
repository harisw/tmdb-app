<?php

namespace Tests\Feature\Service\Accounts;

use App\Models\Country;
use App\Models\User;
use App\Services\Accounts\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}

<?php

namespace Tests\Feature\Data;

use App\Data\DTOs\UserData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_a_verified_email(): void
    {
        $this->assertTrue(UserData::fromModel(User::factory()->create())->email_verified);
    }

    public function test_reports_an_unverified_email(): void
    {
        $this->assertFalse(UserData::fromModel(User::factory()->unverified()->create())->email_verified);
    }

    public function test_reaches_every_page_as_the_shared_auth_user(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/')
            ->assertInertia(fn ($page) => $page
                ->where('auth.user.id', $user->id)
                ->where('auth.user.email_verified', false));
    }
}

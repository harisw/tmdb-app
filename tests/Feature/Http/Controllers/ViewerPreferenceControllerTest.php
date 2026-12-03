<?php

namespace Tests\Feature\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\TitleType;
use App\Models\Country;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewerPreferenceControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_remembers_the_title_type_in_a_cookie(): void
    {
        $this->from('/genre/all')
            ->patch(route('preferences.update'), ['title_type' => TitleType::TV->value])
            ->assertRedirect('/genre/all')
            ->assertCookie(ViewerContext::TITLE_TYPE_COOKIE, TitleType::TV->value);
    }

    public function test_clearing_the_title_type_forgets_the_cookie(): void
    {
        $this->withCookie(ViewerContext::TITLE_TYPE_COOKIE, TitleType::TV->value)
            ->patch(route('preferences.update'), ['title_type' => null])
            ->assertCookieExpired(ViewerContext::TITLE_TYPE_COOKIE);
    }

    public function test_it_rejects_an_unknown_title_type(): void
    {
        $this->patch(route('preferences.update'), ['title_type' => 'anime'])
            ->assertSessionHasErrors('title_type')
            ->assertCookieMissing(ViewerContext::TITLE_TYPE_COOKIE);
    }

    public function test_a_guest_country_is_remembered_in_a_cookie(): void
    {
        $country = Country::factory()->create();

        $this->patch(route('preferences.update'), ['country' => $country->iso2])
            ->assertSessionHasNoErrors()
            ->assertCookie(ViewerContext::COUNTRY_COOKIE, $country->iso2);
    }

    public function test_a_signed_in_users_country_is_saved_on_the_user(): void
    {
        $user = User::factory()->create();
        $country = Country::factory()->create();

        $this->actingAs($user)
            ->patch(route('preferences.update'), ['country' => $country->iso2])
            ->assertSessionHasNoErrors()
            ->assertCookieMissing(ViewerContext::COUNTRY_COOKIE);

        $this->assertSame($country->id, $user->refresh()->country_id);
    }

    public function test_a_signed_in_user_cannot_clear_their_country(): void
    {
        $country = Country::factory()->create();
        $user = User::factory()->create(['country_id' => $country->id]);

        $this->actingAs($user)
            ->patch(route('preferences.update'), ['country' => null])
            ->assertSessionHasErrors('country');

        $this->assertSame($country->id, $user->refresh()->country_id);
    }

    public function test_it_rejects_an_unknown_country(): void
    {
        $this->patch(route('preferences.update'), ['country' => 'ZZ'])
            ->assertSessionHasErrors('country');
    }
}

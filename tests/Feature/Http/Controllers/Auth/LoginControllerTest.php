<?php

namespace Tests\Feature\Http\Controllers\Auth;

use App\Models\User;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class LoginControllerTest extends TestCase
{
    use RefreshDatabase;

    private function failLogin(string $email, int $times): void
    {
        foreach (range(1, $times) as $attempt) {
            $this->post('/login', ['email' => $email, 'password' => 'wrong-password'])
                ->assertSessionHasErrors('email');
        }
    }

    public function test_correct_password_logs_in(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_correct_password_is_refused_after_five_failed_attempts(): void
    {
        $user = User::factory()->create();
        $this->failLogin($user->email, 5);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_four_failed_attempts_do_not_lock_the_account(): void
    {
        $user = User::factory()->create();
        $this->failLogin($user->email, 4);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_successful_login_resets_the_failed_attempt_count(): void
    {
        $user = User::factory()->create();
        $this->failLogin($user->email, 4);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/logout');

        $this->failLogin($user->email, 4);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_lockout_of_one_email_does_not_lock_another(): void
    {
        $locked = User::factory()->create();
        $other = User::factory()->create();
        $this->failLogin($locked->email, 5);

        $this->post('/login', ['email' => $other->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($other);
    }

    public function test_unverified_user_is_logged_in_and_sent_to_the_verification_notice(): void
    {
        $user = User::factory()->unverified()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('verification.notice'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_unverified_sign_in_sends_a_fresh_verification_email(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        Notification::assertSentToTimes($user, QueuedVerifyEmail::class, 1);
    }

    public function test_unverified_sign_in_sends_no_email_while_the_last_one_is_cooling_down(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $user->sendEmailVerificationNotification();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('verification.notice'));

        Notification::assertSentToTimes($user, QueuedVerifyEmail::class, 1);
    }

    public function test_verified_sign_in_sends_no_verification_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        Notification::assertNothingSentTo($user);
    }

    public function test_signing_in_from_a_page_returns_to_that_page(): void
    {
        $user = User::factory()->create();

        $this->from('/genre/drama')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(url('/genre/drama'));
    }

    public function test_signing_in_from_the_login_page_lands_on_home(): void
    {
        $user = User::factory()->create();

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/');
    }

    public function test_signing_in_never_returns_to_another_site(): void
    {
        $user = User::factory()->create();

        $this->from('https://elsewhere.example/genre/drama')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/');
    }

    public function test_the_page_that_asked_for_sign_in_wins_over_the_referring_page(): void
    {
        $user = User::factory()->create();
        $this->get('/settings')->assertRedirect(route('login'));

        $this->from('/genre/drama')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(url('/settings'));
    }

    public function test_unverified_user_opening_the_emailed_link_signed_out_is_returned_to_it_after_signing_in(): void
    {
        $user = User::factory()->unverified()->create();
        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
        $this->get($link)->assertRedirect(route('login'));

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect($link);
    }
}

<?php

namespace Tests\Feature\Http\Controllers\Auth;

use App\Models\Country;
use App\Models\User;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class RegisterControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_is_throttled_after_six_attempts_a_minute(): void
    {
        foreach (range(1, 6) as $attempt) {
            $this->post('/register', [])->assertSessionHasErrors('email');
        }

        $this->post('/register', [])->assertTooManyRequests();
    }

    public function test_verifying_the_email_sends_the_user_to_onboarding(): void
    {
        $user = User::factory()->unverified()->create();
        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($link)->assertRedirect(route('onboarding'));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_emailed_verification_link_works_until_the_configured_expiry(): void
    {
        $user = User::factory()->unverified()->create();
        $link = (new VerifyEmail)->toMail($user)->viewData['url'];

        $this->travel(config('auth.verification.expire') - 1)->minutes();

        $this->actingAs($user)->get($link)->assertRedirect(route('onboarding'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_emailed_verification_link_is_refused_after_the_configured_expiry(): void
    {
        $user = User::factory()->unverified()->create();
        $link = (new VerifyEmail)->toMail($user)->viewData['url'];

        $this->travel(config('auth.verification.expire') + 1)->minutes();

        $this->actingAs($user)->get($link)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_link_with_a_tampered_expiry_is_refused(): void
    {
        $user = User::factory()->unverified()->create();
        $link = (new VerifyEmail)->toMail($user)->viewData['url'];
        $extended = preg_replace('/expires=\d+/', 'expires='.now()->addYear()->timestamp, $link);

        $this->actingAs($user)->get($extended)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_registering_signs_in_queues_the_verification_email_and_shows_the_notice(): void
    {
        Notification::fake();
        $country = Country::factory()->create();

        $this->post('/register', [
            'email' => 'new@example.com',
            'password' => 'a-long-enough-password',
            'password_confirmation' => 'a-long-enough-password',
            'country' => $country->iso2,
        ])->assertRedirect(route('verification.notice'));

        $user = User::whereEmail('new@example.com')->sole();
        $this->assertAuthenticatedAs($user);
        Notification::assertSentTo($user, QueuedVerifyEmail::class);
        $this->assertInstanceOf(ShouldQueue::class, new QueuedVerifyEmail);
    }

    public function test_the_verification_email_goes_on_its_own_queue(): void
    {
        Queue::fake();
        $country = Country::factory()->create();

        $this->post('/register', [
            'email' => 'new@example.com',
            'password' => 'a-long-enough-password',
            'password_confirmation' => 'a-long-enough-password',
            'country' => $country->iso2,
        ]);

        Queue::assertPushedOn(
            QueuedVerifyEmail::QUEUE,
            SendQueuedNotifications::class,
            fn (SendQueuedNotifications $job): bool => $job->notification instanceof QueuedVerifyEmail,
        );
    }

    public function test_production_runs_exactly_one_worker_for_the_verification_queue(): void
    {
        $supervisors = collect(config('horizon.environments.production'))
            ->filter(fn (array $supervisor): bool => in_array(QueuedVerifyEmail::QUEUE, (array) $supervisor['queue'], true));

        $this->assertCount(1, $supervisors);
        $this->assertSame([QueuedVerifyEmail::QUEUE], (array) $supervisors->first()['queue']);
        $this->assertSame(1, $supervisors->first()['minProcesses']);
        $this->assertSame(1, $supervisors->first()['maxProcesses']);
    }

    public function test_the_queued_verification_email_uses_the_chill_template(): void
    {
        $user = User::factory()->unverified()->create();

        $mail = (new QueuedVerifyEmail)->toMail($user);

        $this->assertSame('Confirm your email for Chill', $mail->subject);
        $this->assertSame($user->email, $mail->viewData['email']);
    }

    public function test_the_notice_counts_down_the_cooldown_from_the_email_sent_at_registration(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $user->sendEmailVerificationNotification();

        $this->actingAs($user)->get('/email/verify')->assertInertia(fn ($page) => $page
            ->component('Auth/VerifyEmail')
            ->where('email', $user->email)
            ->where('resendAvailableIn', User::VERIFICATION_EMAIL_COOLDOWN_SECONDS)
        );
    }

    public function test_resending_within_the_cooldown_is_refused_without_sending(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $user->sendEmailVerificationNotification();

        $this->travel(User::VERIFICATION_EMAIL_COOLDOWN_SECONDS - 1)->seconds();

        $this->actingAs($user)
            ->from('/email/verify')
            ->post('/email/verification-notification')
            ->assertRedirect('/email/verify')
            ->assertSessionHasErrors('email');

        Notification::assertSentToTimes($user, QueuedVerifyEmail::class, 1);
    }

    public function test_resending_after_the_cooldown_sends_again_and_restarts_it(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $user->sendEmailVerificationNotification();

        $this->travel(User::VERIFICATION_EMAIL_COOLDOWN_SECONDS + 1)->seconds();

        $this->actingAs($user)
            ->from('/email/verify')
            ->post('/email/verification-notification')
            ->assertRedirect('/email/verify')
            ->assertSessionHas('message');

        Notification::assertSentToTimes($user, QueuedVerifyEmail::class, 2);
        $this->assertSame(User::VERIFICATION_EMAIL_COOLDOWN_SECONDS, $user->verificationEmailAvailableIn());
    }

    public function test_verified_users_are_sent_home_from_the_notice_and_resend_nothing(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->get('/email/verify')->assertRedirect('/');
        $this->actingAs($user)->post('/email/verification-notification')->assertRedirect('/');

        Notification::assertNothingSent();
    }
}

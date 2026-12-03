<?php

namespace Tests\Feature\Service\Personalisation;

use App\Models\Title;
use App\Models\User;
use App\Services\Personalisation\OnboardingService;
use App\Services\Personalisation\TitleInteractionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class OnboardingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();
    }

    public function test_it_likes_every_pick_and_computes_the_taste(): void
    {
        $user = User::factory()->create();
        $titles = Title::factory(3)->embedded()->create();

        $taste = app(OnboardingService::class)->complete($user, $titles->pluck('id')->all());

        $this->assertSame(3, $user->titleStates()->where('liked', true)->count());
        $this->assertNotNull($taste->taste);
    }

    public function test_a_failed_pick_keeps_none_of_them(): void
    {
        $user = User::factory()->create();
        $titles = Title::factory(3)->create();
        $calls = 0;

        $this->partialMock(TitleInteractionService::class, function (MockInterface $mock) use (&$calls): void {
            $mock->shouldReceive('createOrUpdateState')->passthru()->byDefault();
            $mock->shouldReceive('record')->andReturnUsing(function (...$args) use ($mock, &$calls) {
                if (++$calls === 3) {
                    throw new RuntimeException('third pick failed');
                }

                return $mock->createOrUpdateState($mock->createEvent(...$args));
            });
        });

        try {
            app(OnboardingService::class)->complete($user, $titles->pluck('id')->all());
            $this->fail('Expected the third pick to fail.');
        } catch (RuntimeException) {
        }

        $this->assertSame(0, $user->titleStates()->count());
        $this->assertDatabaseCount('title_interaction_events', 0);
    }
}

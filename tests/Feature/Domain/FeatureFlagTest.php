<?php

namespace Tests\Feature\Domain;

use App\Domain\Enums\FeatureFlag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Pennant\Feature;
use Tests\TestCase;

class FeatureFlagTest extends TestCase
{
    use RefreshDatabase;

    public function test_flags_are_stored_globally_even_when_a_user_is_signed_in(): void
    {
        $this->actingAs(User::factory()->create());

        FeatureFlag::HydeSearch->setActive(true);

        $this->assertTrue(FeatureFlag::HydeSearch->isActive());
        $this->assertTrue(Feature::for('global')->active(FeatureFlag::HydeSearch->value));

        FeatureFlag::HydeSearch->setActive(false);

        $this->assertFalse(FeatureFlag::HydeSearch->isActive());
    }
}

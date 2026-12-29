<?php

namespace Tests\Feature\Models;

use App\Models\UserTitleState;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTitleStateTest extends TestCase
{
    use RefreshDatabase;

    public function test_rate_above_five_violates_the_valid_rate_check_constraint(): void
    {
        $this->expectException(QueryException::class);

        UserTitleState::factory()->create(['rate' => 10.1]);
    }
}

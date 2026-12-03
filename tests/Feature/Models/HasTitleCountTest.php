<?php

namespace Tests\Feature\Models;

use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HasTitleCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_most_used_lists_by_title_count_then_name_and_skips_unused(): void
    {
        Genre::factory()->create(['name' => 'Unused', 'count' => 0]);
        $drama = Genre::factory()->create(['name' => 'Drama', 'count' => 5]);
        $action = Genre::factory()->create(['name' => 'Action', 'count' => 5]);
        $comedy = Genre::factory()->create(['name' => 'Comedy', 'count' => 9]);

        $this->assertSame([$comedy->id, $action->id, $drama->id], Genre::mostUsed()->pluck('id')->all());
    }

    public function test_most_used_honours_a_minimum_title_count(): void
    {
        Genre::factory()->create(['count' => 4]);
        $popular = Genre::factory()->create(['count' => 5]);

        $this->assertSame([$popular->id], Genre::mostUsed(5)->pluck('id')->all());
    }
}

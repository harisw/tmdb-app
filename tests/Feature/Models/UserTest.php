<?php

namespace Tests\Feature\Models;

use App\Domain\Enums\UserTitleList;
use App\Models\Title;
use App\Models\User;
use App\Models\UserTitleState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_titles_in_returns_only_the_titles_on_that_list(): void
    {
        Bus::fake();
        $user = User::factory()->create();
        [$liked, $watched] = Title::factory(2)->create();
        UserTitleState::factory()->create(['user_id' => $user->id, 'title_id' => $liked->id, 'liked' => true, 'watched' => false, 'to_watch' => false]);
        UserTitleState::factory()->create(['user_id' => $user->id, 'title_id' => $watched->id, 'liked' => false, 'watched' => true, 'to_watch' => false]);

        $this->assertSame([$liked->id], $user->titlesIn(UserTitleList::LIKED)->pluck('titles.id')->all());
        $this->assertSame([$watched->id], $user->titlesIn(UserTitleList::WATCHED)->pluck('titles.id')->all());
        $this->assertSame([], $user->titlesIn(UserTitleList::TO_WATCH)->pluck('titles.id')->all());
    }
}

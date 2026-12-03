<?php

namespace App\Services\Personalisation;

use App\Data\DTOs\UserTitleEventData;
use App\Domain\Enums\TitleEventType;
use App\Models\TitleInteractionEvent;
use App\Models\User;
use App\Models\UserTitleState;
use Illuminate\Support\Facades\DB;

class TitleInteractionService
{
    /**
     * Record an interaction: append it to the event log and sync the derived
     * UserTitleState row that the read model serves from.
     */
    public function record(User $user, UserTitleEventData $data): UserTitleState
    {
        return DB::transaction(fn (): UserTitleState => $this->createOrUpdateState($this->createEvent($user, $data)));
    }

    public function createEvent(User $user, UserTitleEventData $data): TitleInteractionEvent
    {
        return TitleInteractionEvent::create([
            'user_id' => $user->id,
            'title_id' => $data->title_id,
            'event_type' => $data->type,
            'value' => $data->value,
        ]);
    }

    public function createOrUpdateState(TitleInteractionEvent $event): UserTitleState
    {
        return UserTitleState::updateOrCreate([
            'user_id' => $event->user_id,
            'title_id' => $event->title_id,
        ], $this->getUpdateAttribute($event));
    }

    /**
     * @return array<string, mixed>
     */
    private function getUpdateAttribute(TitleInteractionEvent $event): array
    {
        return match ($event->event_type) {
            TitleEventType::LIKE => [
                'liked' => true,
                ...($event->value !== null ? ['rate' => $event->value] : []),
            ],
            TitleEventType::UNLIKE => ['liked' => false],
            TitleEventType::TO_WATCH_ADDED => ['to_watch' => true],
            TitleEventType::TO_WATCH_REMOVED => ['to_watch' => false],
            TitleEventType::WATCHED => [
                'watched' => true,
                ...($event->value !== null ? ['rate' => $event->value] : []),
            ],
            TitleEventType::WATCHED_REMOVED => ['watched' => false],
        };
    }
}

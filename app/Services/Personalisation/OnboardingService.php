<?php

namespace App\Services\Personalisation;

use App\Data\DTOs\UserTitleEventData;
use App\Domain\Enums\TitleEventType;
use App\Models\User;
use App\Models\UserTaste;
use Illuminate\Support\Facades\DB;

class OnboardingService
{
    public function __construct(
        private readonly TitleInteractionService $interactions,
        private readonly TasteService $tastes,
    ) {}

    /**
     * @param  list<int>  $titleIds
     */
    public function complete(User $user, array $titleIds): UserTaste
    {
        DB::transaction(function () use ($user, $titleIds): void {
            foreach ($titleIds as $titleId) {
                $this->interactions->record($user, new UserTitleEventData($titleId, TitleEventType::LIKE, null));
            }
        });

        return $this->tastes->recompute($user);
    }
}

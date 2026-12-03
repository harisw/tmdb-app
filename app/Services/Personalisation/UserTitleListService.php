<?php

namespace App\Services\Personalisation;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\UserTitleList;
use App\Models\Title;
use App\Models\User;
use App\Services\Catalog\TitleRelations;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\CursorPaginator;

class UserTitleListService
{
    private const PAGE_SIZE = 30;

    /**
     * @return Collection<int, Title>
     */
    public function preview(User $user, UserTitleList $list, ViewerContext $viewer): Collection
    {
        return $user->titlesIn($list)
            ->with(TitleRelations::detail($viewer))
            ->newestFirst()
            ->take(self::PAGE_SIZE)
            ->get();
    }

    /**
     * @return CursorPaginator<int, Title>
     */
    public function titles(User $user, UserTitleList $list, ViewerContext $viewer): CursorPaginator
    {
        return $user->titlesIn($list)
            ->with(TitleRelations::detail($viewer))
            ->newestFirst()
            ->cursorPaginate(self::PAGE_SIZE);
    }
}

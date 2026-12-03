<?php

namespace App\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Data\DTOs\UserTitleEventData;
use App\Domain\Enums\UserTitleList;
use App\Http\Requests\PostTitleEventRequest;
use App\Http\Resources\TitleResource;
use App\Http\Resources\UserTitleStateResource;
use App\Services\Catalog\TitleRelations;
use App\Services\Personalisation\TitleInteractionService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function postTitleEvent(PostTitleEventRequest $req, TitleInteractionService $service): UserTitleStateResource
    {
        return new UserTitleStateResource($service->record($req->user(), UserTitleEventData::from($req->validated())));
    }

    public function titleLists(Request $req, ViewerContext $viewer): Response
    {
        $user = $req->user();

        $lists = collect(UserTitleList::cases())->map(fn (UserTitleList $list) => [
            'value' => $list->value,
            'name' => $list->toName(),
            'url' => $list->toUrl(),
            'titles' => TitleResource::collection(
                $user->titlesIn($list)
                    ->with(TitleRelations::detail($viewer))
                    ->newestFirst()
                    ->take(self::PAGINATE_SIZE)
                    ->get()
            )->resolve(),
        ]);

        return Inertia::render('AllUserLists', [
            'lists' => $lists,
        ]);
    }

    public function showTitleList(Request $req, UserTitleList $type, ViewerContext $viewer): Response
    {
        return Inertia::render('TitleByUserList', [
            'list' => [
                'value' => $type->value,
                'name' => $type->toName(),
            ],
            'titles' => TitleResource::collection(
                $req->user()
                    ->titlesIn($type)
                    ->with(TitleRelations::detail($viewer))
                    ->newestFirst()
                    ->cursorPaginate(self::PAGINATE_SIZE)
            ),
        ]);
    }
}

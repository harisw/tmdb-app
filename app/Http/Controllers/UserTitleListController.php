<?php

namespace App\Http\Controllers;

use App\Data\Contexts\ViewerContext;
use App\Domain\Enums\UserTitleList;
use App\Http\Resources\TitleResource;
use App\Services\Personalisation\UserTitleListService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserTitleListController extends Controller
{
    public function index(Request $req, ViewerContext $viewer, UserTitleListService $lists): Response
    {
        return Inertia::render('AllUserLists', [
            'lists' => collect(UserTitleList::cases())->map(fn (UserTitleList $list) => [
                'value' => $list->value,
                'name' => $list->toName(),
                'url' => $list->toUrl(),
                'titles' => TitleResource::collection($lists->preview($req->user(), $list, $viewer))->resolve(),
            ]),
        ]);
    }

    public function show(Request $req, UserTitleList $type, ViewerContext $viewer, UserTitleListService $lists): Response
    {
        return Inertia::render('TitleByUserList', [
            'list' => [
                'value' => $type->value,
                'name' => $type->toName(),
            ],
            'titles' => TitleResource::collection($lists->titles($req->user(), $type, $viewer)),
        ]);
    }
}

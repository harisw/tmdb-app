<?php

namespace App\Http\Controllers;

use App\Data\DTOs\UserTitleEventData;
use App\Http\Requests\PostTitleEventRequest;
use App\Http\Resources\UserTitleStateResource;
use App\Services\Personalisation\TitleInteractionService;

class TitleEventController extends Controller
{
    public function store(PostTitleEventRequest $req, TitleInteractionService $interactions): UserTitleStateResource
    {
        return new UserTitleStateResource($interactions->record($req->user(), UserTitleEventData::from($req->validated())));
    }
}

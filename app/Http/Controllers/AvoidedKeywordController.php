<?php

namespace App\Http\Controllers;

use App\Http\Requests\AvoidKeywordRequest;
use App\Models\Keyword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AvoidedKeywordController extends Controller
{
    public function store(AvoidKeywordRequest $req, Keyword $keyword): RedirectResponse
    {
        $req->user()->avoidedKeywords()->syncWithoutDetaching([$keyword->id]);

        return redirect()->back();
    }

    public function destroy(Request $req, Keyword $keyword): RedirectResponse
    {
        $req->user()->avoidedKeywords()->detach($keyword->id);

        return redirect()->back();
    }
}

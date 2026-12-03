<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendVerificationEmailUnlessRecent();

            return redirect()->intended(route('verification.notice'));
        }

        return redirect()->intended($this->pageSignedInFrom($request));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function pageSignedInFrom(Request $request): string
    {
        $previous = url()->previous('/');
        $isOwnPage = str_starts_with($previous, $request->getSchemeAndHttpHost().'/');
        $isAuthPage = in_array(parse_url($previous, PHP_URL_PATH), ['/login', '/register'], true);

        return $isOwnPage && ! $isAuthPage ? $previous : '/';
    }
}

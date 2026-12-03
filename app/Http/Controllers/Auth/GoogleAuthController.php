<?php

namespace App\Http\Controllers\Auth;

use App\Data\DTOs\GoogleUserData;
use App\Http\Controllers\Controller;
use App\Services\Accounts\UserService;
use Auth;
use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\User;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

class GoogleAuthController extends Controller
{
    public function __construct(private UserService $userService) {}

    public function redirect(): SymfonyRedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        /** @var User $googleUser */
        $googleUser = Socialite::driver('google')->user();
        $data = GoogleUserData::fromSocialite($googleUser);

        if (! $data->email_verified) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Your Google account email is not verified.']);
        }

        Auth::login($this->userService->signInWithGoogle($data), true);

        return redirect('/');
    }
}

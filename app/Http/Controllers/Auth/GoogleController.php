<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\DemoGoogleSignIn;
use App\Services\GoogleAccountLinker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    private const REMEMBER = 'auth.google.remember';

    public function redirect(Request $request, DemoGoogleSignIn $demo)
    {
        if ($demo->enabled()) {
            return redirect()->route('auth.google.demo');
        }

        $request->session()->put(self::REMEMBER, $request->boolean('remember'));

        return Socialite::driver('google')
            ->with(['hd' => config('services.google.staff_domain')])
            ->redirect();
    }

    public function callback(Request $request, GoogleAccountLinker $linker)
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect()->route('login')->withErrors(['google' => 'Google sign-in failed. Try again.']);
        }

        try {
            $user = $linker->link((string) $google->getId(), (string) $google->getEmail(), $google->user, $google->getAvatar());
        } catch (\DomainException $e) {
            return redirect()->route('login')->withErrors(['google' => $e->getMessage()]);
        }

        Auth::login($user, remember: (bool) $request->session()->pull(self::REMEMBER, false));

        return redirect()->intended(route('dashboard'));
    }
}

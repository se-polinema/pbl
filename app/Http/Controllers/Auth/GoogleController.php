<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')
            ->with(['hd' => 'polinema.ac.id'])
            ->redirect();
    }

    public function callback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect()->route('login')->withErrors(['google' => 'Google login gagal. Coba lagi.']);
        }

        if (! str_ends_with($googleUser->getEmail(), '@polinema.ac.id')) {
            return redirect()->route('login')
                ->withErrors(['google' => 'Hanya akun @polinema.ac.id yang diizinkan.']);
        }

        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $googleUser->getEmail())
            ->first();

        if (! $user) {
            $user = User::create([
                'name'          => $googleUser->getName(),
                'email'         => $googleUser->getEmail(),
                'google_id'     => $googleUser->getId(),
                'avatar'        => $googleUser->getAvatar(),
                'auth_provider' => 'google',
                'password'      => null,
            ]);
        } else {
            $user->update([
                'google_id'     => $googleUser->getId(),
                'avatar'        => $googleUser->getAvatar(),
                'auth_provider' => 'google',
            ]);
        }

        Auth::login($user, remember: true);

        return redirect()->intended(route('dashboard'));
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\DemoGoogleSignIn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

/** Stands in for Google's account chooser on a developer machine. */
class DemoGoogleController extends Controller
{
    public function __construct(private DemoGoogleSignIn $signIn)
    {
    }

    public function show()
    {
        abort_unless($this->signIn->enabled(), 404);

        return Inertia::render('Auth/DemoGoogle', ['accounts' => $this->signIn->accounts()]);
    }

    public function store(Request $request)
    {
        abort_unless($this->signIn->enabled(), 404);

        $data = $request->validate(['email' => 'required|email']);

        try {
            $user = $this->signIn->resolve($data['email']);
        } catch (\DomainException $e) {
            return redirect()->route('login')->withErrors(['google' => $e->getMessage()]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        // A full page load, so the browser receives the signed-in route list.
        return Inertia::location(redirect()->intended(route('dashboard'))->getTargetUrl());
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Support\SiakadLogin;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Setting::class);

        return Inertia::render('Admin/Settings', [
            'siakadEnabled' => SiakadLogin::enabled(),
            'status'        => session('status'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('update', Setting::class);

        $request->validate([
            'siakad_login_enabled' => 'required|boolean',
        ]);

        Setting::set('siakad_login_enabled', $request->boolean('siakad_login_enabled') ? '1' : '0');

        return back()->with('status', 'saved');
    }
}

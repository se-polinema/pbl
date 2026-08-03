<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function index(): Response
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        return Inertia::render('Admin/Settings', [
            'siakadEnabled' => (bool) (int) Setting::get('siakad_login_enabled', config('services.siakad.enabled') ? '1' : '0'),
            'status'        => session('status'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $request->validate([
            'siakad_login_enabled' => 'required|boolean',
        ]);

        Setting::set('siakad_login_enabled', $request->boolean('siakad_login_enabled') ? '1' : '0');

        return back()->with('status', 'saved');
    }
}

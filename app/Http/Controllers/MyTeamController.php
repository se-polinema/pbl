<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The student menu's shortcuts to their own team's pages. They only ever read
 * the signed-in user's team; the page they lead to authorizes itself.
 */
class MyTeamController extends Controller
{
    public function team(Request $request): RedirectResponse|Response
    {
        return $this->open($request, 'teams.show', 'My team');
    }

    public function logbook(Request $request): RedirectResponse|Response
    {
        return $this->open($request, 'logbooks.index', 'Logbook');
    }

    public function tasks(Request $request): RedirectResponse|Response
    {
        return $this->open($request, 'tasks.index', 'Tasks');
    }

    private function open(Request $request, string $route, string $title): RedirectResponse|Response
    {
        $team = $request->user()->activeTeam();

        return $team ? redirect()->route($route, $team) : Inertia::render('My/NoTeam', ['title' => $title]);
    }
}

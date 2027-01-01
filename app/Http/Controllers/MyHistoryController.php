<?php

namespace App\Http\Controllers;

use App\Services\StudentHistory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The signed-in student's own record; it reads nothing of anyone else's work. */
class MyHistoryController extends Controller
{
    public function __invoke(Request $request, StudentHistory $history): Response
    {
        return Inertia::render('My/History', ['terms' => $history->of($request->user())]);
    }
}

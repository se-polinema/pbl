<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SemesterController extends Controller
{
    /**
     * Persist the user's chosen academic term in the session.
     *
     * The term_id is validated against the academic_terms table so an
     * attacker cannot inject an arbitrary ID.
     */
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'term_id' => ['bail', 'required', 'uuid', 'exists:academic_terms,id'],
        ]);

        session(['active_term_id' => $request->input('term_id')]);

        return back();
    }
}

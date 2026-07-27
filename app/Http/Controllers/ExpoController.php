<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Services\ExpoService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ExpoController extends Controller
{
    public function __construct(private ExpoService $service) {}

    public function show(Team $team)
    {
        return Inertia::render('Expo/Show', [
            'team'          => $team->load('project'),
            'feedbacks'     => $team->expoFeedbacks()->latest()->get(),
            'averageRating' => $this->service->averageRating($team),
        ]);
    }

    public function feedback(Request $request, Team $team)
    {
        $request->validate([
            'visitor_name' => 'nullable|string|max:255',
            'organization' => 'nullable|string|max:255',
            'rating'       => 'required|integer|between:1,5',
            'comment'      => 'nullable|string|max:1000',
        ]);

        try {
            $this->service->submitVisitorFeedback($team, $request->all(), auth()->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Terima kasih atas masukan Anda!');
    }

    public function industryFeedback(Request $request, Team $team)
    {
        $request->validate([
            'contact_name' => 'nullable|string|max:255',
            'organization' => 'required|string|max:255',
            'rating'       => 'required|integer|between:1,5',
            'comment'      => 'nullable|string|max:2000',
            'responses'    => 'nullable|array',
        ]);

        try {
            $this->service->submitIndustryFeedback($team, $request->all());
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Industry feedback submitted.');
    }
}

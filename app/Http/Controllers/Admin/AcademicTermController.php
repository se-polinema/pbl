<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcademicTermRequest;
use App\Models\AcademicTerm;
use App\Services\AcademicTermService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AcademicTermController extends Controller
{
    public function __construct(private readonly AcademicTermService $terms) {}

    public function index(): Response
    {
        Gate::authorize('viewAny', AcademicTerm::class);

        $active = AcademicTerm::where('is_active', true)->first();

        return Inertia::render('Admin/Terms', [
            // What activating another term would leave behind.
            'unfinished' => $active ? $this->terms->unfinished($active) : [],
            'terms' => AcademicTerm::orderByDesc('start_date')->get()->map(fn (AcademicTerm $term) => [
                'id' => $term->id,
                'label' => $term->label,
                'semester_type' => $term->semester_type,
                'academic_year' => $term->academic_year,
                'start_date' => $term->start_date->toDateString(),
                'end_date' => $term->end_date->toDateString(),
                'is_active' => $term->is_active,
                'is_closed' => $term->isClosed(),
                'start_fixed' => $this->terms->startIsFixed($term),
                'can' => [
                    'activate' => ! $term->is_active && Gate::allows('activate', $term),
                    'update' => Gate::allows('update', $term),
                    'close' => ! $term->is_active && Gate::allows('close', $term),
                    'reopen' => $term->isClosed() && Gate::allows('reopen', $term),
                    'delete' => Gate::allows('delete', $term) && ! $term->is_active && ! $this->terms->isReferenced($term),
                ],
            ]),
        ]);
    }

    public function store(AcademicTermRequest $request): RedirectResponse
    {
        $term = $this->terms->create($request->validated());

        return back()->with('success', "{$term->label} created.");
    }

    public function update(AcademicTermRequest $request, AcademicTerm $academicTerm): RedirectResponse
    {
        $this->terms->update($academicTerm, $request->validated());

        return back()->with('success', "{$academicTerm->label} saved.");
    }

    public function activate(Request $request, AcademicTerm $academicTerm): RedirectResponse
    {
        Gate::authorize('activate', $academicTerm);

        $data = $request->validate(['acknowledged' => ['sometimes', 'boolean']]);

        try {
            $this->terms->activate($academicTerm, $request->user(), (bool) ($data['acknowledged'] ?? false));
        } catch (\DomainException $e) {
            return back()->withErrors(['term' => $e->getMessage()]);
        }

        return back()->with('success', "{$academicTerm->label} is now the active term.");
    }

    public function close(Request $request, AcademicTerm $academicTerm): RedirectResponse
    {
        Gate::authorize('close', $academicTerm);

        try {
            $this->terms->close($academicTerm, $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['term' => $e->getMessage()]);
        }

        return back()->with('success', "{$academicTerm->label} is closed.");
    }

    public function reopen(Request $request, AcademicTerm $academicTerm): RedirectResponse
    {
        Gate::authorize('reopen', $academicTerm);

        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        try {
            $this->terms->reopen($academicTerm, $request->user(), $data['reason']);
        } catch (\DomainException $e) {
            return back()->withErrors(['term' => $e->getMessage()]);
        }

        return back()->with('success', "{$academicTerm->label} is open again.");
    }

    public function destroy(AcademicTerm $academicTerm): RedirectResponse
    {
        Gate::authorize('delete', $academicTerm);

        try {
            $this->terms->delete($academicTerm);
        } catch (\DomainException $e) {
            return back()->withErrors(['term' => $e->getMessage()]);
        }

        return back()->with('success', "{$academicTerm->label} deleted.");
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\RollUpRequest;
use App\Http\Requests\RosterRowsRequest;
use App\Imports\RosterImport;
use App\Models\AcademicTerm;
use App\Models\ClassGroup;
use App\Models\StudyProgram;
use App\Services\RollUpService;
use App\Services\RosterPlanService;
use App\Services\TermContext;
use App\Support\Uuid;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

/** Filling the class lists of the term selected in the header (PRD-17). */
class NewTermRosterController extends Controller
{
    public function __construct(
        private readonly RollUpService $rollUp,
        private readonly RosterPlanService $plans,
        private readonly TermContext $terms,
    ) {}

    public function rollUp(Request $request): Response
    {
        Gate::authorize('fillTerm', ClassGroup::class);

        $to = $this->terms->current();
        $programId = $request->user()->study_program_id;
        $sources = $to === null ? collect() : AcademicTerm::where('start_date', '<', $to->start_date)
            ->whereIn('id', ClassGroup::where('study_program_id', $programId)->select('academic_term_id'))
            ->orderByDesc('start_date')
            ->get();
        $from = $sources->firstWhere('id', Uuid::orNull($request->query('from'))) ?? $sources->first();
        $classes = $from === null ? collect() : ClassGroup::with('studyProgram')
            ->withCount('members')
            ->where('study_program_id', $programId)
            ->where('academic_term_id', $from->id)
            ->orderBy('name')
            ->get();
        $chosen = array_filter((array) $request->query('classes', []), fn ($id) => $classes->contains('id', $id));

        return Inertia::render('Classes/RollUp', [
            'term' => $to ? ['id' => $to->id, 'label' => $to->label] : null,
            'sources' => $sources->map(fn (AcademicTerm $term) => ['value' => $term->id, 'label' => $term->label])->values(),
            'from' => $from?->id,
            'classes' => $classes->map(fn (ClassGroup $class) => ['id' => $class->id, 'name' => $class->name, 'students' => $class->members_count])->values(),
            'preview' => $to === null ? [] : $this->rollUp->preview($classes->whereIn('id', $chosen)->values(), $to),
        ]);
    }

    public function storeRollUp(RollUpRequest $request): RedirectResponse
    {
        $chosen = collect($request->validated('classes'));
        $classes = ClassGroup::with('studyProgram')->whereKey($chosen->pluck('id'))->get();

        try {
            $done = $this->rollUp->apply($classes, $request->term(), $chosen->pluck('name', 'id')->all(), $request->user());
        } catch (\DomainException $e) {
            return back()->withErrors(['classes' => $e->getMessage()]);
        }

        return redirect()->route('classes.index')
            ->with('success', "{$done['carried']} student(s) moved up, {$done['graduated']} marked graduated.");
    }

    public function upload(): Response
    {
        Gate::authorize('fillTerm', ClassGroup::class);

        return $this->uploadPage();
    }

    public function preview(Request $request): Response
    {
        Gate::authorize('fillTerm', [ClassGroup::class, $this->terms->current()]);

        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:5120']);
        $term = $this->terms->current();
        abort_if($term === null, 422);
        $import = new RosterImport;

        try {
            Excel::import($import, $request->file('file'));
        } catch (\DomainException $e) {
            return $this->uploadPage(['fileError' => $e->getMessage()]);
        }

        return $this->uploadPage([
            'rows' => $import->rows(),
            'preview' => $this->plans->plan($import->rows(), StudyProgram::findOrFail($request->user()->study_program_id), $term),
            'rejected' => $import->rejected(),
        ]);
    }

    public function storeUpload(RosterRowsRequest $request): RedirectResponse
    {
        $done = $this->plans->apply(
            $request->validated('rows'),
            StudyProgram::findOrFail($request->user()->study_program_id),
            $request->term(),
            $request->user(),
        );

        $response = redirect()->route('classes.index')->with('success',
            "{$done['created']} new student(s), {$done['moved']} placed in a class, {$done['statuses']} status change(s).");

        return $done['skipped'] === [] ? $response : $response->withErrors(['class' => 'Not applied: '.implode(' ', $done['skipped'])]);
    }

    private function uploadPage(array $props = []): Response
    {
        $term = $this->terms->current();

        return Inertia::render('Classes/Upload', $props + [
            'term' => $term ? ['id' => $term->id, 'label' => $term->label] : null,
        ]);
    }
}

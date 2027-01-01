<?php

namespace App\Http\Controllers;

use App\Http\Resources\User\UserPresenter;
use App\Models\PblBlock;
use App\Models\TeachingEvaluation;
use App\Models\User;
use App\Services\TeachingEvaluationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use App\Support\Uuid;

class TeachingEvaluationController extends Controller
{
    public function __construct(private TeachingEvaluationService $service) {}

    public function index(PblBlock $pblBlock)
    {
        Gate::authorize('viewAny', [TeachingEvaluation::class, $pblBlock]);

        $student   = auth()->user();
        $lecturers = $pblBlock->blockLecturers()->with('user', 'course')->get();

        UserPresenter::for($student, $pblBlock)->on($lecturers, 'user');

        return Inertia::render('TeachingEvaluation/Index', [
            'block'             => $pblBlock->load('academicTerm', 'studyProgram'),
            'lecturers'         => $lecturers,
            'status'            => $this->service->evaluationStatus($pblBlock, $student),
            'blockQuestions'    => $this->service->blockQuestions(),
            'lecturerQuestions' => $this->service->lecturerQuestions(),
            'can'               => ['submit' => Gate::allows('create', [TeachingEvaluation::class, $pblBlock])],
        ]);
    }

    public function storeBlock(Request $request, PblBlock $pblBlock)
    {
        Gate::authorize('create', [TeachingEvaluation::class, $pblBlock]);

        $data = $request->validate([
            'responses.overall'     => 'required|integer|between:1,5',
            'responses.relevance'   => 'required|integer|between:1,5',
            'responses.methodology' => 'required|integer|between:1,5',
            'responses.support'     => 'required|integer|between:1,5',
            'responses.comment'     => 'nullable|string|max:2000',
        ]);

        try {
            $this->service->submitBlockEval($pblBlock, auth()->user(), $data['responses']);
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Evaluasi PBL berhasil dikirim.');
    }

    public function storeLecturer(Request $request, PblBlock $pblBlock)
    {
        Gate::authorize('create', [TeachingEvaluation::class, $pblBlock, User::find(Uuid::orNull($request->input('lecturer_id')))]);

        $data = $request->validate([
            'lecturer_id'                => 'bail|required|uuid|exists:users,id',
            'responses.teaching_quality' => 'required|integer|between:1,5',
            'responses.feedback_quality' => 'required|integer|between:1,5',
            'responses.availability'     => 'required|integer|between:1,5',
            'responses.comment'          => 'nullable|string|max:2000',
        ]);

        try {
            $lecturer = User::findOrFail($request->lecturer_id);
            $this->service->submitLecturerEval(
                $pblBlock, auth()->user(), $lecturer, $data['responses']
            );
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Evaluasi dosen berhasil dikirim.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\ObeReport;
use App\Models\PblBlock;
use App\Services\ObeReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ObeReportController extends Controller
{
    public function __construct(private ObeReportService $service) {}

    public function show(PblBlock $pblBlock)
    {
        Gate::authorize('view', [ObeReport::class, $pblBlock]);

        $report = ObeReport::where('pbl_block_id', $pblBlock->id)->first();

        return Inertia::render('ObeReport/Show', [
            'block'  => $pblBlock->load('academicTerm', 'studyProgram'),
            'report' => $this->service->visibleTo($report, $pblBlock, auth()->user()),
            'can'    => [
                'generate' => Gate::allows('generate', [ObeReport::class, $pblBlock]),
                'finalize' => $report !== null && Gate::allows('finalize', $report),
            ],
        ]);
    }

    public function generate(Request $request, PblBlock $pblBlock)
    {
        Gate::authorize('generate', [ObeReport::class, $pblBlock]);

        $request->validate([
            'improvement_actions' => 'nullable|string',
        ]);

        try {
            $this->service->generate($pblBlock, auth()->user(), $request->input('improvement_actions'));
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Laporan OBE berhasil dibuat.');
    }

    public function finalize(Request $request, ObeReport $obeReport)
    {
        Gate::authorize('finalize', $obeReport);

        $request->validate([
            'improvement_actions' => 'nullable|string',
        ]);

        try {
            $this->service->finalize($obeReport, $request->input('improvement_actions'));
        } catch (\DomainException $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }

        return back()->with('success', 'Laporan OBE telah difinalisasi.');
    }
}

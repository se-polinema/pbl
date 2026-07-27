<?php

namespace App\Http\Controllers;

use App\Models\ObeReport;
use App\Models\PblBlock;
use App\Services\ObeReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ObeReportController extends Controller
{
    public function __construct(private ObeReportService $service) {}

    public function show(PblBlock $pblBlock)
    {
        return Inertia::render('ObeReport/Show', [
            'block'  => $pblBlock->load('academicTerm', 'studyProgram'),
            'report' => $pblBlock->obeReport,
        ]);
    }

    public function generate(Request $request, PblBlock $pblBlock)
    {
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

<?php

namespace App\Http\Controllers;

use App\Exports\GradeReportExport;
use App\Exports\LogbookReportExport;
use App\Models\ObeReport;
use App\Models\PblBlock;
use App\Models\Team;
use App\Services\ObeReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function index(Request $request, PblBlock $pblBlock)
    {
        Gate::authorize('report.block', $pblBlock);

        $pblBlock->load(['studyProgram', 'academicTerm', 'teams']);
        $report = ObeReport::where('pbl_block_id', $pblBlock->id)->first();

        // A lecturer exports the logbooks of their own classes only.
        $block = $pblBlock->withoutRelations();
        $exportable = $pblBlock->teams
            ->filter(fn (Team $team) => Gate::allows('report.logbook', $team->setRelation('block', $block)))
            ->map(fn (Team $team) => $team->only(['id', 'name']))
            ->values();

        return Inertia::render('Reports/Index', [
            'block'     => $pblBlock,
            'obeReport' => app(ObeReportService::class)->visibleTo($report, $pblBlock, $request->user()),
            'teams'     => $exportable,
            'can'       => [
                'grades'  => Gate::allows('report.grades', $pblBlock),
                'logbook' => $exportable->isNotEmpty(),
            ],
        ]);
    }

    public function gradeExcel(Request $request, PblBlock $pblBlock)
    {
        Gate::authorize('report.grades', $pblBlock);

        $filename = 'grades-' . str($pblBlock->name)->slug() . '.xlsx';

        return Excel::download(new GradeReportExport($pblBlock), $filename);
    }

    public function logbookExcel(Request $request, Team $team)
    {
        Gate::authorize('report.logbook', $team);

        $filename = 'logbook-' . str($team->name)->slug() . '.xlsx';

        return Excel::download(new LogbookReportExport($team), $filename);
    }

    public function obePdf(Request $request, PblBlock $pblBlock)
    {
        Gate::authorize('report.block', $pblBlock);

        $report = app(ObeReportService::class)->visibleTo(
            ObeReport::where('pbl_block_id', $pblBlock->id)->firstOrFail(),
            $pblBlock,
            $request->user(),
        );
        $pblBlock->load(['studyProgram', 'academicTerm']);

        $pdf = Pdf::loadView('pdf.obe-report', [
            'block'  => $pblBlock,
            'report' => $report,
        ])->setPaper('a4', 'portrait');

        $filename = 'obe-report-' . str($pblBlock->name)->slug() . '.pdf';

        return $pdf->download($filename);
    }
}

<?php

namespace App\Http\Controllers;

use App\Exports\GradeReportExport;
use App\Exports\LogbookReportExport;
use App\Models\ObeReport;
use App\Models\PblBlock;
use App\Models\Team;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function index(Request $request, PblBlock $pblBlock)
    {
        $pblBlock->load(['studyProgram', 'academicTerm', 'teams', 'obeReport']);

        return Inertia::render('Reports/Index', [
            'block'     => $pblBlock,
            'obeReport' => $pblBlock->obeReport,
            'teams'     => $pblBlock->teams,
        ]);
    }

    public function gradeExcel(Request $request, PblBlock $pblBlock)
    {
        $filename = 'grades-' . str($pblBlock->name)->slug() . '.xlsx';

        return Excel::download(new GradeReportExport($pblBlock), $filename);
    }

    public function logbookExcel(Request $request, Team $team)
    {
        $filename = 'logbook-' . str($team->name)->slug() . '.xlsx';

        return Excel::download(new LogbookReportExport($team), $filename);
    }

    public function obePdf(Request $request, PblBlock $pblBlock)
    {
        $report = ObeReport::where('pbl_block_id', $pblBlock->id)->firstOrFail();
        $pblBlock->load(['studyProgram', 'academicTerm']);

        $pdf = Pdf::loadView('pdf.obe-report', [
            'block'  => $pblBlock,
            'report' => $report,
        ])->setPaper('a4', 'portrait');

        $filename = 'obe-report-' . str($pblBlock->name)->slug() . '.pdf';

        return $pdf->download($filename);
    }
}

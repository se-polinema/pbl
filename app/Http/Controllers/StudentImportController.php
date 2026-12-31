<?php

namespace App\Http\Controllers;

use App\Imports\StudentsImport;
use App\Models\PblBlock;
use App\Services\PblBlockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class StudentImportController extends Controller
{
    public function __construct(private PblBlockService $blocks) {}

    public function show(PblBlock $pblBlock)
    {
        Gate::authorize('import', $pblBlock);

        return Inertia::render('Students/Import', [
            'block'    => $pblBlock->load('academicTerm', 'studyProgram'),
            'enrolled' => $pblBlock->enrollments()->count(),
        ]);
    }

    public function import(Request $request, PblBlock $pblBlock)
    {
        Gate::authorize('import', $pblBlock);

        $request->validate([
            'file'       => 'required|file|mimes:xlsx,xls,csv|max:5120',
            'class_name' => 'nullable|string|max:20',
        ]);

        $import = new StudentsImport();

        try {
            DB::transaction(function () use ($request, $pblBlock, $import) {
                Excel::import($import, $request->file('file'));

                if ($request->filled('class_name')) {
                    $this->blocks->enrollStudents($pblBlock, $import->studentIds(), $request->input('class_name'));
                }
            });
        } catch (\Maatwebsite\Excel\Validators\ValidationException|\DomainException $e) {
            return back()->withErrors(['file' => 'File tidak valid: ' . $e->getMessage()]);
        }

        $rejected = $import->rejected();
        $summary  = "Import selesai: {$import->importedCount()} mahasiswa baru, {$import->skippedCount()} dilewati, "
            .count($rejected).' ditolak.';

        return back()->with('success', $summary)->with('rejected', $rejected);
    }
}

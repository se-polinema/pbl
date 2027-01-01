<?php

namespace App\Http\Controllers;

use App\Imports\StudentsImport;
use App\Models\ClassGroup;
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
            'block'       => $pblBlock->load('academicTerm', 'studyProgram'),
            'enrolled'    => $pblBlock->enrollments()->count(),
            'classGroups' => ClassGroup::forBlock($pblBlock)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function import(Request $request, PblBlock $pblBlock)
    {
        Gate::authorize('import', $pblBlock);

        if (is_string($request->input('class_name'))) {
            $request->merge(['class_name' => ClassGroup::normalizeName($request->input('class_name'))]);
        }

        $request->validate([
            'file'       => 'required|file|mimes:xlsx,xls,csv|max:5120',
            'class_name' => 'nullable|string|max:'.ClassGroup::NAME_LENGTH,
        ]);

        $import = new StudentsImport();
        $left = [];

        try {
            DB::transaction(function () use ($request, $pblBlock, $import, &$left) {
                Excel::import($import, $request->file('file'));

                // No class for a file that enrolls nobody.
                if ($request->filled('class_name') && $import->studentIds() !== []) {
                    $classGroup = $this->blocks->classNamed($pblBlock, $request->input('class_name'));
                    $left = $this->blocks->enrollStudents($pblBlock, $import->studentIds(), $classGroup);
                }
            });
        } catch (\Maatwebsite\Excel\Validators\ValidationException|\DomainException $e) {
            return back()->withErrors(['file' => 'File tidak valid: ' . $e->getMessage()]);
        }

        // No row number: these rows were read; the enrollment was refused.
        $notEnrolled = implode(' ', array_map(fn (array $student) => " Tidak didaftarkan: {$student['name']} ({$student['reason']})", $left));
        $rejected = $import->rejected();
        $summary  = "Import selesai: {$import->importedCount()} mahasiswa baru, {$import->skippedCount()} dilewati, "
            .count($rejected).' ditolak.'.$notEnrolled;

        return back()->with('success', $summary)->with('rejected', $rejected);
    }
}

<?php
namespace App\Http\Controllers;

use App\Imports\StudentsImport;
use App\Models\Enrollment;
use App\Models\PblBlock;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class StudentImportController extends Controller
{
    public function show(PblBlock $pblBlock)
    {
        return Inertia::render('Students/Import', [
            'block'    => $pblBlock->load('academicTerm', 'studyProgram'),
            'enrolled' => $pblBlock->enrollments()->count(),
        ]);
    }

    public function import(Request $request, PblBlock $pblBlock)
    {
        $request->validate([
            'file'       => 'required|file|mimes:xlsx,xls,csv|max:5120',
            'class_name' => 'nullable|string|max:20',
        ]);

        $import = new StudentsImport();

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            return back()->withErrors(['file' => 'File tidak valid: ' . $e->getMessage()]);
        }

        if ($request->filled('class_name')) {
            $unenrolled = User::where('auth_provider', 'siakad')
                ->whereDoesntHave('enrollments', fn($q) => $q->where('pbl_block_id', $pblBlock->id))
                ->get();

            foreach ($unenrolled as $student) {
                Enrollment::firstOrCreate(
                    ['pbl_block_id' => $pblBlock->id, 'user_id' => $student->id],
                    ['class_name' => $request->input('class_name'), 'enrolled_at' => now()]
                );
            }
        }

        $imported = $import->importedCount();
        $skipped  = $import->skippedCount();

        return back()->with('success', "Import selesai: {$imported} mahasiswa baru, {$skipped} dilewati.");
    }
}

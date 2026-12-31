<?php

namespace Database\Seeders\Demo;

use App\Enums\DegreeLevel;
use App\Enums\SemesterType;
use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\Department;
use App\Models\StudyProgram;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AcademicDemoSeeder extends Seeder
{
    use GuardsEnvironment;

    private const COURSES = [
        'TI'  => ['TI601' => 'Rekayasa Perangkat Lunak', 'TI602' => 'Basis Data Lanjut', 'TI603' => 'Pemrograman Web'],
        'SIB' => ['SIB601' => 'Sistem Informasi Manajemen', 'SIB602' => 'Analisis Proses Bisnis', 'SIB603' => 'E-Commerce'],
    ];

    public function run(DemoWorld $world): void
    {
        $this->guardEnvironment();

        $world->department = Department::create([
            'code' => 'JTI', 'name' => 'Jurusan Teknologi Informasi', 'short_name' => 'JTI',
        ]);

        $program = fn (string $code, string $name) => StudyProgram::create([
            'department_id' => $world->department->id,
            'code'          => $code,
            'name'          => $name,
            'short_name'    => $code,
            'level'         => DegreeLevel::D4->value,
        ]);
        $world->ti  = $program('TI', 'Teknik Informatika');
        $world->sib = $program('SIB', 'Sistem Informasi Bisnis');

        // Program and department scope of the demo heads (PRD-02).
        foreach (['coordinator' => ['study_program_id' => $world->ti->id], 'kaprodi' => ['study_program_id' => $world->ti->id], 'kajur' => ['department_id' => $world->department->id]] as $key => $scope) {
            $world->user($key)->forceFill($scope)->saveQuietly();
        }

        foreach (self::COURSES as $code => $courses) {
            $programId = $code === 'TI' ? $world->ti->id : $world->sib->id;

            foreach ($courses as $courseCode => $name) {
                $world->courses[$code][] = Course::create([
                    'study_program_id' => $programId,
                    'code'             => $courseCode,
                    'name'             => $name,
                    'credits'          => 3,
                    'semester'         => 5,
                    'is_pbl'           => true,
                ]);
            }
        }

        // The previous term is always the other half of the academic year, whatever today is.
        $start = $world->startOf('running');
        $odd   = $start->month >= 7;
        $year  = $odd ? $start->year : $start->year - 1;

        $world->previousTerm = $this->term($odd ? $year : $year - 1, ! $odd, $world->startOf('finished'), false);
        $world->currentTerm  = $this->term($year, $odd, $start, true);
    }

    private function term(int $year, bool $odd, Carbon $start, bool $active): AcademicTerm
    {
        return AcademicTerm::create([
            'code'          => $year.'/'.($year + 1).'-'.($odd ? 1 : 2),
            'name'          => ($odd ? 'Ganjil ' : 'Genap ').$year.'/'.($year + 1),
            'semester_type' => $odd ? SemesterType::Odd : SemesterType::Even,
            'academic_year' => $year,
            'start_date'    => $start->toDateString(),
            'end_date'      => $start->copy()->addWeeks(20)->toDateString(),
            'is_active'     => $active,
        ]);
    }
}

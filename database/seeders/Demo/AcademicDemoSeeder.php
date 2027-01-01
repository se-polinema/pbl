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

    /** Of the second-year blocks, which only the bulk data has. */
    private const LEVEL_2_COURSES = [
        'TI'  => ['TI301' => 'Pemrograman Berorientasi Objek', 'TI302' => 'Basis Data', 'TI303' => 'Desain Antarmuka'],
        'SIB' => ['SIB301' => 'Pemrograman Web Dasar', 'SIB302' => 'Analisis Sistem Informasi', 'SIB303' => 'Basis Data Bisnis'],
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
        $scopes = [
            'coordinator'     => ['study_program_id' => $world->ti->id],
            'kaprodi'         => ['study_program_id' => $world->ti->id],
            'coordinator.sib' => ['study_program_id' => $world->sib->id],
            'kaprodi.sib'     => ['study_program_id' => $world->sib->id],
            'kajur'           => ['department_id' => $world->department->id],
        ];

        foreach ($scopes as $key => $scope) {
            $world->user($key)->forceFill($scope)->saveQuietly();
        }

        foreach ([[self::COURSES, '', 5], [self::LEVEL_2_COURSES, '2', 3]] as [$list, $suffix, $semester]) {
            foreach ($list as $code => $courses) {
                $programId = $code === 'TI' ? $world->ti->id : $world->sib->id;

                foreach ($courses as $courseCode => $name) {
                    $world->courses[$code.$suffix][] = Course::create([
                        'study_program_id' => $programId,
                        'code'             => $courseCode,
                        'name'             => $name,
                        'credits'          => 3,
                        'semester'         => $semester,
                        'is_pbl'           => true,
                    ]);
                }
            }
        }

        // The previous term is the semester before, whatever today is. An academic
        // year starts with the odd semester, so only an odd term reaches back a year.
        $start = $world->startOf('running');
        $odd   = $start->month >= 7;
        $year  = $odd ? $start->year : $start->year - 1;

        $world->previousTerm = $this->term($odd ? $year - 1 : $year, ! $odd, $world->startOf('finished'), false);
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

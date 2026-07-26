<?php

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\Department;
use App\Models\ScheduleTemplate;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // --- Roles ---
        $roles = ['student', 'lecturer', 'program_coordinator', 'kaprodi', 'kajur'];
        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        // --- Department ---
        $dept = Department::firstOrCreate(
            ['code' => 'JTI'],
            ['name' => 'Jurusan Teknologi Informasi', 'short_name' => 'JTI']
        );

        // --- Study Programs ---
        $ti = StudyProgram::firstOrCreate(
            ['code' => 'TI'],
            [
                'department_id' => $dept->id,
                'name'          => 'Teknik Informatika',
                'short_name'    => 'TI',
                'level'         => 'D4',
            ]
        );
        $sib = StudyProgram::firstOrCreate(
            ['code' => 'SIB'],
            [
                'department_id' => $dept->id,
                'name'          => 'Sistem Informasi Bisnis',
                'short_name'    => 'SIB',
                'level'         => 'D4',
            ]
        );

        // --- Courses (TI — PBL subjects) ---
        $tiCourses = [
            ['code' => 'TI601', 'name' => 'Rekayasa Perangkat Lunak', 'credits' => 3, 'semester' => 5, 'is_pbl' => true],
            ['code' => 'TI602', 'name' => 'Basis Data Lanjut',        'credits' => 3, 'semester' => 5, 'is_pbl' => true],
            ['code' => 'TI603', 'name' => 'Pemrograman Web',           'credits' => 3, 'semester' => 5, 'is_pbl' => true],
        ];
        $tiCourseModels = [];
        foreach ($tiCourses as $data) {
            $tiCourseModels[] = Course::firstOrCreate(
                ['code' => $data['code']],
                array_merge($data, ['study_program_id' => $ti->id])
            );
        }

        // --- Courses (SIB — PBL subjects) ---
        $sibCourses = [
            ['code' => 'SIB601', 'name' => 'Sistem Informasi Manajemen', 'credits' => 3, 'semester' => 5, 'is_pbl' => true],
            ['code' => 'SIB602', 'name' => 'Analisis Proses Bisnis',     'credits' => 3, 'semester' => 5, 'is_pbl' => true],
            ['code' => 'SIB603', 'name' => 'E-Commerce',                  'credits' => 3, 'semester' => 5, 'is_pbl' => true],
        ];
        $sibCourseModels = [];
        foreach ($sibCourses as $data) {
            $sibCourseModels[] = Course::firstOrCreate(
                ['code' => $data['code']],
                array_merge($data, ['study_program_id' => $sib->id])
            );
        }

        // --- CPL (TI) ---
        $tiCpls = [
            ['code' => 'CPL-1', 'description' => 'Mampu menerapkan pengetahuan matematika dan sains dalam bidang teknologi informasi.', 'sort_order' => 1],
            ['code' => 'CPL-2', 'description' => 'Mampu merancang dan mengimplementasikan sistem perangkat lunak berbasis kebutuhan.', 'sort_order' => 2],
            ['code' => 'CPL-3', 'description' => 'Mampu bekerja sama dalam tim multidisiplin untuk menyelesaikan proyek teknologi.', 'sort_order' => 3],
        ];
        $tiCplModels = [];
        foreach ($tiCpls as $data) {
            $tiCplModels[] = Cpl::firstOrCreate(
                ['study_program_id' => $ti->id, 'code' => $data['code']],
                array_merge($data, ['study_program_id' => $ti->id])
            );
        }

        // --- CPL (SIB) ---
        $sibCpls = [
            ['code' => 'CPL-1', 'description' => 'Mampu menganalisis dan merancang sistem informasi bisnis yang efektif.', 'sort_order' => 1],
            ['code' => 'CPL-2', 'description' => 'Mampu mengelola proyek sistem informasi secara profesional.', 'sort_order' => 2],
            ['code' => 'CPL-3', 'description' => 'Mampu berkomunikasi dan berkolaborasi efektif dalam lingkungan bisnis.', 'sort_order' => 3],
        ];
        $sibCplModels = [];
        foreach ($sibCpls as $data) {
            $sibCplModels[] = Cpl::firstOrCreate(
                ['study_program_id' => $sib->id, 'code' => $data['code']],
                array_merge($data, ['study_program_id' => $sib->id])
            );
        }

        // --- CPMK for TI courses + CPL mapping ---
        $cpmkData = [
            // RPL → CPL-1, CPL-2
            [$tiCourseModels[0], 'CPMK-1', 'Mahasiswa mampu menganalisis kebutuhan perangkat lunak.', [$tiCplModels[0], $tiCplModels[1]]],
            [$tiCourseModels[0], 'CPMK-2', 'Mahasiswa mampu merancang arsitektur sistem perangkat lunak.', [$tiCplModels[1]]],
            // Basis Data → CPL-1, CPL-2
            [$tiCourseModels[1], 'CPMK-1', 'Mahasiswa mampu merancang skema basis data yang optimal.', [$tiCplModels[0], $tiCplModels[1]]],
            [$tiCourseModels[1], 'CPMK-2', 'Mahasiswa mampu mengimplementasikan query lanjut.', [$tiCplModels[1]]],
            // Pemrograman Web → CPL-2, CPL-3
            [$tiCourseModels[2], 'CPMK-1', 'Mahasiswa mampu membangun aplikasi web full-stack.', [$tiCplModels[1], $tiCplModels[2]]],
            [$tiCourseModels[2], 'CPMK-2', 'Mahasiswa mampu menerapkan keamanan aplikasi web.', [$tiCplModels[1]]],
        ];
        foreach ($cpmkData as [$course, $code, $desc, $cpls]) {
            $cpmk = Cpmk::firstOrCreate(
                ['course_id' => $course->id, 'code' => $code],
                ['description' => $desc, 'sort_order' => (int) substr($code, -1)]
            );
            $cpmk->cpls()->syncWithoutDetaching(collect($cpls)->pluck('id')->toArray());
        }

        // --- Academic Term (current) ---
        AcademicTerm::firstOrCreate(
            ['code' => '2025/2026-1'],
            [
                'name'          => 'Ganjil 2025/2026',
                'semester_type' => 'ganjil',
                'academic_year' => 2025,
                'start_date'    => '2025-09-01',
                'end_date'      => '2026-01-31',
                'is_active'     => true,
            ]
        );

        // --- Default 16-week PBL Schedule Template ---
        $template = ScheduleTemplate::firstOrCreate(
            ['name' => 'PBL 16 Minggu (Standard)'],
            ['description' => 'Template jadwal PBL standar 16 minggu: 1 proposal + 3 milestone.', 'total_weeks' => 16, 'is_default' => true]
        );
        if ($template->milestones()->count() === 0) {
            $milestones = [
                ['label' => 'Proposal',      'week_offset' => 4,  'sort_order' => 1, 'is_gate' => true,  'is_proposal' => true,  'is_defense' => false, 'weight' => 15.00],
                ['label' => 'Milestone 1',   'week_offset' => 8,  'sort_order' => 2, 'is_gate' => true,  'is_proposal' => false, 'is_defense' => false, 'weight' => 20.00],
                ['label' => 'Milestone 2',   'week_offset' => 12, 'sort_order' => 3, 'is_gate' => true,  'is_proposal' => false, 'is_defense' => false, 'weight' => 25.00],
                ['label' => 'Defense & Expo','week_offset' => 16, 'sort_order' => 4, 'is_gate' => true,  'is_proposal' => false, 'is_defense' => true,  'weight' => 40.00],
            ];
            foreach ($milestones as $m) {
                $template->milestones()->create($m);
            }
        }

        // --- Demo Users ---
        $kajur = User::firstOrCreate(
            ['email' => 'kajur@polinema.ac.id'],
            ['name' => 'Dr. Kajur Demo', 'password' => Hash::make('password'), 'nip' => '196001010000', 'auth_provider' => 'local']
        );
        $kajur->syncRoles(['kajur']);

        $kaprodi = User::firstOrCreate(
            ['email' => 'kaprodi.ti@polinema.ac.id'],
            ['name' => 'Dr. Kaprodi TI Demo', 'password' => Hash::make('password'), 'nip' => '196001010001', 'auth_provider' => 'local']
        );
        $kaprodi->syncRoles(['kaprodi']);

        $lecturer = User::firstOrCreate(
            ['email' => 'dosen@polinema.ac.id'],
            ['name' => 'Dosen Demo', 'password' => Hash::make('password'), 'nip' => '196001010002', 'auth_provider' => 'local']
        );
        $lecturer->syncRoles(['lecturer']);

        $student = User::firstOrCreate(
            ['email' => 'mahasiswa@polinema.ac.id'],
            ['name' => 'Mahasiswa Demo', 'password' => Hash::make('password'), 'nim' => '2341760001', 'auth_provider' => 'local']
        );
        $student->syncRoles(['student']);
    }
}

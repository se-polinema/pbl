<?php

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\Department;
use App\Models\DeliverableTemplate;
use App\Models\PblBlock;
use App\Models\Rubric;
use App\Models\ScheduleTemplate;
use App\Models\StudyProgram;
use App\Models\Team;
use App\Models\User;
use App\Models\GitIdentity;
use App\Models\Logbook;
use App\Models\Project;
use App\Models\ProjectComment;
use App\Models\ProjectShowcase;
use App\Models\Repository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use App\Services\ConsultationService;
use App\Services\ShowcaseService;
use App\Services\DeliverableService;
use App\Services\EvidenceVerifier;
use App\Services\GradingService;
use App\Services\LogbookService;
use App\Services\MilestoneService;
use App\Services\PblBlockService;
use App\Services\ProposalService;
use App\Services\TaskService;
use App\Services\TeamService;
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
        $roles = ['student', 'lecturer', 'program_coordinator', 'kaprodi', 'kajur', 'admin'];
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
        $tiCourseDefs = [
            ['code' => 'TI601', 'name' => 'Rekayasa Perangkat Lunak', 'credits' => 3, 'semester' => 5, 'is_pbl' => true],
            ['code' => 'TI602', 'name' => 'Basis Data Lanjut',        'credits' => 3, 'semester' => 5, 'is_pbl' => true],
            ['code' => 'TI603', 'name' => 'Pemrograman Web',           'credits' => 3, 'semester' => 5, 'is_pbl' => true],
        ];
        $tiCourseModels = [];
        foreach ($tiCourseDefs as $data) {
            $tiCourseModels[] = Course::firstOrCreate(
                ['code' => $data['code']],
                array_merge($data, ['study_program_id' => $ti->id])
            );
        }

        // --- Courses (SIB — PBL subjects) ---
        $sibCourseDefs = [
            ['code' => 'SIB601', 'name' => 'Sistem Informasi Manajemen', 'credits' => 3, 'semester' => 5, 'is_pbl' => true],
            ['code' => 'SIB602', 'name' => 'Analisis Proses Bisnis',     'credits' => 3, 'semester' => 5, 'is_pbl' => true],
            ['code' => 'SIB603', 'name' => 'E-Commerce',                  'credits' => 3, 'semester' => 5, 'is_pbl' => true],
        ];
        $sibCourseModels = [];
        foreach ($sibCourseDefs as $data) {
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

        // --- Academic Term (current, ganjil — active) ---
        $term = AcademicTerm::firstOrCreate(
            ['code' => '2025/2026-1'],
            [
                'name'          => 'Ganjil 2025/2026',
                'semester_type' => 'odd',
                'academic_year' => 2025,
                'start_date'    => '2025-09-01',
                'end_date'      => '2026-01-31',
                'is_active'     => true,
            ]
        );

        // --- Academic Term (upcoming, genap — inactive, for semester-selector demo) ---
        AcademicTerm::firstOrCreate(
            ['code' => '2025/2026-2'],
            [
                'name'          => 'Genap 2025/2026',
                'semester_type' => 'even',
                'academic_year' => 2026,
                'start_date'    => '2026-02-01',
                'end_date'      => '2026-07-31',
                'is_active'     => false,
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

        $admin = User::firstOrCreate(
            ['email' => 'admin@polinema.ac.id'],
            ['name' => 'Admin Demo', 'password' => Hash::make('password'), 'auth_provider' => 'local']
        );
        $admin->syncRoles(['admin']);

        // --- Default Settings ---
        \App\Models\Setting::set('siakad_login_enabled', '1');

        // --- Demo PBL Block (TI, Ganjil 2025/2026) ---
        if (PblBlock::where('name', 'PBL TI Ganjil 2025/2026')->doesntExist()) {
            $blockService = app(PblBlockService::class);

            $block = $blockService->createWithTimeline([
                'study_program_id'     => $ti->id,
                'academic_term_id'     => $term->id,
                'schedule_template_id' => $template->id,
                'coordinator_id'       => $kaprodi->id,
                'name'                 => 'PBL TI Ganjil 2025/2026',
                'description'          => 'Blok PBL semester ganjil 2025/2026 untuk program studi Teknik Informatika.',
                'max_teams_per_project' => 3,
                'course_ids'           => [$tiCourseModels[0]->id, $tiCourseModels[1]->id, $tiCourseModels[2]->id],
                'lecturer_assignments' => [
                    ['user_id' => $lecturer->id, 'course_id' => $tiCourseModels[0]->id, 'is_coordinator' => true],
                    ['user_id' => $lecturer->id, 'course_id' => $tiCourseModels[1]->id, 'is_coordinator' => false],
                    ['user_id' => $lecturer->id, 'course_id' => $tiCourseModels[2]->id, 'is_coordinator' => false],
                ],
            ]);

            // Enroll demo student into class 3B-TI
            $blockService->enrollStudents($block, [$student->id], '3B-TI');

            // Create an approved demo project via ProposalService
            $proposalService = app(ProposalService::class);
            $proposal = $proposalService->propose($block, $lecturer, [
                'title'             => 'Sistem Informasi Manajemen Aset Kampus',
                'description'       => 'Proyek pengembangan sistem informasi untuk manajemen aset kampus berbasis web.',
                'type'              => 'internal',
                'sharing_mode'      => 'exclusive',
                'max_team_size'     => 5,
                'max_teams'         => 1,
                'problem_statement' => 'Pengelolaan aset kampus saat ini masih manual dan tidak terintegrasi.',
                'expected_outcome'  => 'Sistem informasi berbasis web yang dapat mengelola aset kampus secara terpusat.',
            ]);

            // Approve the proposal
            $proposalService->approve($proposal, $kaprodi, 'Proposal disetujui. Silakan mulai pengerjaan proyek.');

            // Update block status to 'proposal' (open for project submissions)
            $block->update(['status' => 'proposal']);

            // Create demo team "Tim Alpha" assigned to the approved project
            $approvedProject = $block->projects()->where('status', 'approved')->first();
            if ($approvedProject && Team::where('name', 'Tim Alpha')->doesntExist()) {
                $teamService = app(TeamService::class);
                $team = $teamService->create($block, $student, [
                    'name'       => 'Tim Alpha',
                    'code'       => 'T-01',
                    'join_mode'  => 'open',
                    'project_id' => $approvedProject->id,
                ]);
                $teamService->assignProject($team, $approvedProject);
            }
        }

        // ─── Sprint 3 demo ────────────────────────────────────────────────────
        $block = PblBlock::where('name', 'PBL TI Ganjil 2025/2026')->first();
        $team  = Team::where('code', 'T-01')->first();

        if ($block && $team) {
            $proposalMilestone = $block->milestones()->where('is_proposal', true)->first();

            if ($proposalMilestone && $proposalMilestone->status === 'upcoming') {
                $milestoneService = app(MilestoneService::class);
                $milestoneService->openMilestone($proposalMilestone);

                // Add a deliverable template with 3 checklist items
                if (!$proposalMilestone->template()->exists()) {
                    $tpl = DeliverableTemplate::create([
                        'milestone_id' => $proposalMilestone->id,
                        'title'        => 'Template Proposal',
                        'description'  => 'Dokumen dan artefak yang wajib dikumpulkan pada milestone Proposal.',
                    ]);
                    foreach ([
                        ['label' => 'Dokumen Proposal (PDF)',  'sort_order' => 1],
                        ['label' => 'Slide Presentasi',        'sort_order' => 2],
                        ['label' => 'Prototype / Wireframe',   'sort_order' => 3],
                    ] as $item) {
                        $tpl->items()->create($item);
                    }
                }

                // Seed 3 tasks for the demo team
                $taskService = app(TaskService::class);
                foreach ([
                    ['title' => 'Identifikasi kebutuhan sistem', 'column' => 'done',        'priority' => 'high'],
                    ['title' => 'Penulisan dokumen proposal',     'column' => 'in_progress', 'priority' => 'high'],
                    ['title' => 'Persiapan slide presentasi',     'column' => 'todo',        'priority' => 'medium'],
                ] as $taskData) {
                    $taskService->create($team, $proposalMilestone, $taskData);
                }
            }
        }

        // ─── Sprint 4 demo ────────────────────────────────────────────────────
        $block = PblBlock::where('name', 'PBL TI Ganjil 2025/2026')->first();
        $team  = Team::where('code', 'T-01')->first();

        if ($block && $team) {
            $proposalMilestone = $block->milestones()->where('is_proposal', true)->first();
            $course            = $block->courses()->first();
            $lecturerUser      = User::role('lecturer')->first();
            $studentUser       = User::role('student')->first();

            if ($course && $proposalMilestone && !Rubric::where('pbl_block_id', $block->id)->exists()) {
                $cpmk = $course->cpmks()->first();

                $rubric = Rubric::create([
                    'course_id'    => $course->id,
                    'pbl_block_id' => $block->id,
                    'name'         => 'Rubrik Proposal - ' . $course->name,
                    'definition'   => [
                        'criteria' => [
                            [
                                'id'      => 'c1',
                                'name'    => 'Identifikasi Masalah',
                                'cpmk_id' => $cpmk?->id ?? 1,
                                'weight'  => 40,
                                'levels'  => [
                                    ['score' => 4, 'label' => 'Sangat Baik', 'description' => 'Masalah teridentifikasi dengan sangat jelas'],
                                    ['score' => 3, 'label' => 'Baik',        'description' => 'Masalah teridentifikasi dengan baik'],
                                    ['score' => 2, 'label' => 'Cukup',       'description' => 'Masalah cukup teridentifikasi'],
                                    ['score' => 1, 'label' => 'Kurang',      'description' => 'Masalah kurang jelas'],
                                ],
                            ],
                            [
                                'id'      => 'c2',
                                'name'    => 'Solusi yang Diusulkan',
                                'cpmk_id' => $cpmk?->id ?? 1,
                                'weight'  => 60,
                                'levels'  => [
                                    ['score' => 4, 'label' => 'Sangat Baik', 'description' => 'Solusi sangat inovatif dan feasible'],
                                    ['score' => 3, 'label' => 'Baik',        'description' => 'Solusi inovatif'],
                                    ['score' => 2, 'label' => 'Cukup',       'description' => 'Solusi cukup'],
                                    ['score' => 1, 'label' => 'Kurang',      'description' => 'Solusi kurang jelas'],
                                ],
                            ],
                        ],
                    ],
                    'is_active' => true,
                ]);

                // Submit & accept a deliverable
                $deliverableService = app(DeliverableService::class);
                $submitter          = $studentUser ?? $lecturerUser;

                $deliverable = $deliverableService->submit($team, $proposalMilestone, $submitter, [
                    'title'       => 'Proposal Tim Alpha',
                    'description' => 'Dokumen proposal proyek PBL Tim Alpha',
                    'notes'       => 'Versi pertama proposal.',
                ]);

                $deliverableService->accept($deliverable, $lecturerUser);

                // Grade the team
                $gradingService = app(GradingService::class);
                $gradingService->grade(
                    $rubric,
                    $team,
                    $lecturerUser,
                    ['c1' => 4, 'c2' => 3],
                    'Proposal sangat baik',
                    $deliverable->id
                );
            }
        }

        // ─── Sprint 5 demo ────────────────────────────────────────────────────
        $block       = PblBlock::where('name', 'PBL TI Ganjil 2025/2026')->first();
        $team        = Team::where('code', 'T-01')->first();
        $lecturerUser = User::role('lecturer')->first();
        $studentUser  = User::role('student')->first();

        if ($block && $team && $studentUser && $lecturerUser) {
            $proposalMilestone = $block->milestones()->where('is_proposal', true)->first();

            // Register a fake git repository for the team
            if ($team->repositories()->doesntExist()) {
                Repository::create([
                    'team_id'        => $team->id,
                    'provider'       => 'github',
                    'url'            => 'https://github.com/polinema-pbl/tim-alpha',
                    'default_branch' => 'main',
                ]);
            }

            // Register student's git identity
            if ($studentUser->gitIdentities()->doesntExist()) {
                GitIdentity::create([
                    'user_id'  => $studentUser->id,
                    'provider' => 'github',
                    'email'    => $studentUser->email,
                ]);
            }

            // Create and verify a logbook entry
            if ($proposalMilestone && $team->logbooks()->doesntExist()) {
                $logbookService = app(LogbookService::class);
                $verifier       = app(EvidenceVerifier::class);

                $logbook = $logbookService->create($team, $studentUser, $proposalMilestone, [
                    'week'     => 1,
                    'activity' => 'Melakukan identifikasi kebutuhan sistem dan analisis domain masalah.',
                    'hours'    => 4.0,
                ]);

                $logbookService->addEvidence($logbook, [
                    'type' => 'url',
                    'ref'  => 'https://github.com/polinema-pbl/tim-alpha/issues/1',
                ]);

                $logbook = $logbookService->submit($logbook, $verifier);
                $logbookService->verify($logbook, $lecturerUser);
            }

            // Schedule a consultation
            if ($proposalMilestone && $team->consultations()->doesntExist()) {
                $consultationService = app(ConsultationService::class);
                $consultationService->schedule($team, $lecturerUser, $proposalMilestone, [
                    'scheduled_at' => now()->addDays(2),
                    'topic'        => 'Review dokumen proposal dan rencana pengembangan',
                ]);
            }

            // --- Sprint 6: Peer/Self assessment + contribution recompute ---
            if ($proposalMilestone && \App\Models\PeerAssessment::where('team_id', $team->id)->doesntExist()) {
                $peerService = app(\App\Services\PeerAssessmentService::class);
                try {
                    $peerService->submitPeer($proposalMilestone, $studentUser, $lecturerUser, $team, [
                        'contribution' => 4,
                        'communication' => 3,
                        'quality' => 4,
                        'comment' => 'Sangat aktif berkontribusi.',
                    ]);
                } catch (\DomainException $e) {
                    // Lecturer may not be a team member — skip gracefully
                }
                $peerService->submitSelf($proposalMilestone, $studentUser, $team, [
                    'contribution' => 3,
                    'communication' => 3,
                    'quality' => 3,
                ]);
                $peerService->submitReflection($proposalMilestone, $studentUser, $team, [
                    'what_went_well'   => 'Kerja sama tim berjalan baik.',
                    'what_to_improve'  => 'Manajemen waktu perlu diperbaiki.',
                    'learning_outcome' => 'Memahami proses analisis kebutuhan sistem.',
                    'rating'           => 4,
                ]);
            }

            app(\App\Services\ContributionService::class)->recompute($team);

            // ─── Sprint 7 demo ────────────────────────────────────────────────────
            // Ensure a defense milestone exists
            $defenseMilestone = $block->milestones()->where('is_defense', true)->first();
            if (! $defenseMilestone) {
                $defenseMilestone = \App\Models\Milestone::firstOrCreate(
                    ['pbl_block_id' => $block->id, 'is_defense' => true],
                    [
                        'label'              => 'M3 — Sidang & Expo',
                        'week_offset'        => 16,
                        'sort_order'         => 4,
                        'is_gate'            => true,
                        'is_proposal'        => false,
                        'approval_required'  => true,
                        'weight'             => 40,
                        'status'             => 'open',
                        'due_date'           => '2026-01-31',
                    ]
                );
            } else {
                $defenseMilestone->update(['status' => 'open']);
            }

            $defenseService = app(\App\Services\DefenseService::class);
            $expoService    = app(\App\Services\ExpoService::class);

            if ($team->defenses()->doesntExist()) {
                try {
                    $defense = $defenseService->schedule($team, $defenseMilestone, [
                        'scheduled_at'     => '2026-01-20 09:00:00',
                        'location'         => 'Ruang Sidang 301',
                        'duration_minutes' => 90,
                        'panel_user_ids'   => [],
                    ]);

                    if ($lecturerUser) {
                        $defenseService->submitScore($defense, $lecturerUser, [
                            'presentation' => 4,
                            'q_and_a'      => 3,
                            'innovation'   => 4,
                            'impact'       => 4,
                        ], 'Presentasi sangat baik, inovasi menonjol.');
                        $defenseService->setVerdict($defense, \App\Enums\DefenseVerdict::Pass, 'Proyek memenuhi semua kriteria kelulusan.');
                    }

                    $expoService->submitVisitorFeedback($team, [
                        'visitor_name' => 'Ahmad Santoso',
                        'organization' => 'PT Teknologi Nusantara',
                        'rating'       => 5,
                        'comment'      => 'Proyek yang sangat relevan untuk industri!',
                    ]);

                    $expoService->submitIndustryFeedback($team, [
                        'contact_name' => 'Dewi Pratiwi',
                        'organization' => 'CV Digital Solusi',
                        'rating'       => 4,
                        'comment'      => 'Potensial untuk dikembangkan lebih lanjut.',
                    ]);

                    $origSvc = app(\App\Services\OriginalityService::class);
                    $check   = $origSvc->submitCheck($team);
                    $origSvc->pollCheck($check);
                } catch (\DomainException $e) {
                    // Skip if already seeded
                }
            }
        }

        // ─── Sprint 8 demo ────────────────────────────────────────────────────
        $block       = \App\Models\PblBlock::first();
        $studentUser = \App\Models\User::where('email', 'mahasiswa@polinema.ac.id')->first();
        $kaprodiUser = \App\Models\User::where('email', 'kaprodi.ti@polinema.ac.id')->first()
            ?? \App\Models\User::where('email', 'dosen@polinema.ac.id')->first();

        if ($block && $studentUser && $kaprodiUser) {
            $evalSvc   = app(\App\Services\TeachingEvaluationService::class);
            $reportSvc = app(\App\Services\ObeReportService::class);

            try {
                $evalSvc->submitBlockEval($block, $studentUser, [
                    'overall'     => 4,
                    'relevance'   => 5,
                    'methodology' => 4,
                    'support'     => 4,
                    'comment'     => 'PBL sangat membantu pengembangan kompetensi profesional.',
                ]);

                $blockLecturers = $block->blockLecturers()->with('user')->get();
                foreach ($blockLecturers as $blockLecturer) {
                    if ($blockLecturer->user) {
                        try {
                            $evalSvc->submitLecturerEval($block, $studentUser, $blockLecturer->user, [
                                'teaching_quality' => 4,
                                'feedback_quality' => 4,
                                'availability'     => 5,
                                'comment'          => 'Dosen sangat responsif.',
                            ]);
                        } catch (\DomainException) {}
                    }
                }

                $reportSvc->generate(
                    $block,
                    $kaprodiUser,
                    "1. Tingkatkan jumlah minggu untuk fase pengembangan proyek.\n2. Tambah sesi bimbingan terjadwal.\n3. Perluas kolaborasi dengan industri untuk proyek berikutnya."
                );
            } catch (\DomainException) {
                // Already seeded
            }
        }

        // ─── Sprint 9 demo: Public Showcase ───────────────────────────────────
        $block = PblBlock::first();
        if ($block) {
            $showcaseSvc    = app(ShowcaseService::class);
            $completedProject = $block->projects()->where('status', 'completed')->first()
                ?? $block->projects()->where('status', 'approved')->first();

            if ($completedProject && ! $completedProject->showcase()->exists()) {
                try {
                    $showcaseSvc->publish($completedProject, [
                        'tagline'         => 'Solusi terpadu manajemen aset kampus berbasis web.',
                        'cover_image_url' => null,
                        'story'           => [
                            'problem'    => 'Pengelolaan aset kampus masih manual dan terfragmentasi di berbagai unit.',
                            'solution'   => 'Sistem informasi berbasis Laravel + Vue.js dengan RFID integration untuk tracking real-time.',
                            'impact'     => 'Efisiensi pengelolaan meningkat 60%, laporan aset otomatis dapat dihasilkan dalam hitungan detik.',
                            'tech_stack' => ['Laravel 13', 'Vue.js 3', 'PostgreSQL', 'Inertia.js', 'Tailwind CSS'],
                        ],
                    ]);

                    $showcaseSvc->feature($completedProject, 1);
                } catch (\DomainException) {
                    // Already showcased
                }
            }
        }

        // ─── Pagination demo data ──────────────────────────────────────────────
        // Ensures every paginated list exceeds its page-1 threshold so pagination
        // can be exercised visually and in automated tests. All blocks are guarded
        // by a count() check for idempotency (re-running the seeder is safe).
        $pgBlock     = PblBlock::where('name', 'PBL TI Ganjil 2025/2026')->first();
        $pgTeam      = Team::where('code', 'T-01')->first();
        $pgStudent   = User::where('email', 'mahasiswa@polinema.ac.id')->first();
        $pgLectr     = User::where('email', 'dosen@polinema.ac.id')->first();
        $pgTi        = StudyProgram::where('code', 'TI')->first();
        $pgSib       = StudyProgram::where('code', 'SIB')->first();
        $pgTerm      = AcademicTerm::where('code', '2025/2026-1')->first();
        $pgTermGenap = AcademicTerm::where('code', '2025/2026-2')->first();
        $pgTpl       = ScheduleTemplate::where('name', 'PBL 16 Minggu (Standard)')->first();
        $pgKaprodi   = User::where('email', 'kaprodi.ti@polinema.ac.id')->first();

        // 1. Blocks — page size 15, need 16+. Split ~half between ganjil and genap
        //    so the semester-selector filter visibly changes the Blocks list.
        if (PblBlock::count() < 17 && $pgTi && $pgSib && $pgTerm && $pgTpl && $pgKaprodi) {
            $needed = 17 - PblBlock::count();
            for ($i = 0; $i < $needed; $i++) {
                // Even-indexed blocks → ganjil term; odd-indexed → genap term (if it exists).
                $termForBlock = ($i % 2 === 0 || ! $pgTermGenap)
                    ? $pgTerm->id
                    : $pgTermGenap->id;
                PblBlock::factory()->create([
                    'study_program_id'     => $i % 2 === 0 ? $pgTi->id : $pgSib->id,
                    'academic_term_id'     => $termForBlock,
                    'schedule_template_id' => $pgTpl->id,
                    'coordinator_id'       => $pgKaprodi->id,
                    'status'               => 'setup',
                ]);
            }
        }

        // 2. Public showcase projects — browse page size 12, projects index page size 15; create 16
        if (Project::where('visibility', 'public')->count() < 16 && $pgBlock && $pgLectr) {
            $needed = 16 - Project::where('visibility', 'public')->count();
            for ($i = 0; $i < $needed; $i++) {
                $pub = Project::factory()->create([
                    'pbl_block_id'     => $pgBlock->id,
                    'status'           => 'completed',
                    'visibility'       => 'public',
                    'proposed_by_id'   => $pgLectr->id,
                    'proposed_by_role' => 'lecturer',
                ]);
                ProjectShowcase::factory()
                    ->when($i < 3, fn($f) => $f->featured())
                    ->create([
                        'project_id'   => $pub->id,
                        'published_at' => now()->subDays($i + 1),
                    ]);
            }
        }

        // 3. Teams — page size 15, need 16+
        if (Team::count() < 17 && $pgBlock) {
            $needed = 17 - Team::count();
            Team::factory()->count($needed)->create([
                'pbl_block_id' => $pgBlock->id,
            ]);
        }

        // 4. Logbooks for demo team — page size 20, need 22+
        if ($pgTeam && $pgStudent && $pgBlock && $pgTeam->logbooks()->count() < 22) {
            $milestone = $pgBlock->milestones()->first();
            if ($milestone) {
                $needed = 22 - $pgTeam->logbooks()->count();
                Logbook::factory()->count($needed)->create([
                    'team_id'      => $pgTeam->id,
                    'user_id'      => $pgStudent->id,
                    'milestone_id' => $milestone->id,
                ]);
            }
        }

        // 5. Notifications for demo student — page size 20, need 25+
        if ($pgStudent && $pgStudent->notifications()->count() < 25) {
            $needed = 25 - $pgStudent->notifications()->count();
            $rows   = [];
            for ($i = 0; $i < $needed; $i++) {
                $rows[] = [
                    'id'              => (string) Str::uuid(),
                    'type'            => \App\Notifications\NotificationTypes::aliasFor(\App\Notifications\LogbookVerified::class),
                    'notifiable_type' => $pgStudent->getMorphClass(),
                    'notifiable_id'   => $pgStudent->id,
                    'data'            => json_encode(['message' => 'Logbook #' . ($i + 1) . ' telah diverifikasi.']),
                    'read_at'         => $i < 10 ? now()->subHours($i + 1)->toDateTimeString() : null,
                    'created_at'      => now()->subMinutes($needed - $i)->toDateTimeString(),
                    'updated_at'      => now()->subMinutes($needed - $i)->toDateTimeString(),
                ];
            }
            DB::table('notifications')->insert($rows);
        }

        // 6. Pending guestbook comments — page size 20, need 25+
        $firstPublicProject = Project::where('visibility', 'public')->first();
        if ($firstPublicProject && ProjectComment::where('status', 'pending')->count() < 25) {
            $needed = 25 - ProjectComment::where('status', 'pending')->count();
            ProjectComment::factory()->count($needed)->create([
                'project_id' => $firstPublicProject->id,
                // factory default: status = 'pending'
            ]);
        }

        // 7. Audit-log rows — page size 50, need 55+
        if (Activity::count() < 55 && $pgLectr && $pgBlock) {
            $needed = 55 - Activity::count();
            for ($i = 0; $i < $needed; $i++) {
                $causer  = $i % 2 === 0 ? $pgLectr : ($pgStudent ?? $pgLectr);
                $subject = $i % 3 === 0 ? $pgBlock  : ($pgTeam  ?? $pgBlock);
                activity()
                    ->causedBy($causer)
                    ->performedOn($subject)
                    ->log('Pagination demo activity #' . ($i + 1));
            }
        }
    }
}

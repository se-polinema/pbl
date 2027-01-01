<?php

namespace Database\Seeders\Demo;

use App\Enums\BlockStatus;
use App\Enums\ProjectSharingMode;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\ProposalStatus;
use App\Models\PblBlock;
use App\Models\ProjectProposal;
use App\Models\ScheduleTemplate;
use App\Models\User;
use App\Services\PblBlockService;
use App\Services\ProposalService;
use Illuminate\Database\Seeder;

class PblCycleDemoSeeder extends Seeder
{
    use GuardsEnvironment;

    /** Approved projects per block: [title, problem statement]. */
    private const PROJECTS = [
        'finished' => [
            ['Sistem Informasi Aset Kampus', 'Pencatatan aset masih di lembar kerja terpisah sehingga stok sering tidak cocok.'],
            ['Aplikasi Antrean Layanan Akademik', 'Mahasiswa menunggu lama di loket tanpa tahu nomor antrean yang sedang dilayani.'],
            ['Portal Peminjaman Ruang', 'Jadwal ruang rapat sering bentrok karena pemesanan lewat pesan pribadi.'],
            ['Katalog Produk UMKM Desa', 'Pelaku usaha kecil belum punya etalase daring untuk produknya.'],
        ],
        'running' => [
            ['Platform Bimbingan Skripsi Daring', 'Riwayat bimbingan tidak tercatat sehingga revisi sering terulang.'],
            ['Dasbor Pemantauan Energi Gedung', 'Pemakaian listrik gedung hanya diketahui dari tagihan bulanan.'],
            ['Aplikasi Laporan Kerusakan Fasilitas', 'Laporan kerusakan disampaikan lisan dan sering terlewat.'],
            ['Sistem Presensi Kegiatan Organisasi', 'Rekap kehadiran kegiatan masih dihitung manual dari kertas.'],
        ],
        'minimal' => [
            ['Sistem Kasir Koperasi', 'Transaksi koperasi belum menghasilkan laporan stok harian.'],
            ['Toko Daring Kerajinan Lokal', 'Pesanan lewat pesan singkat sering hilang atau tertukar.'],
        ],
    ];

    public function run(DemoWorld $world, PblBlockService $blocks, ProposalService $proposals): void
    {
        $this->guardEnvironment();

        $world->template = $this->template();

        foreach (['finished', 'running', 'new', 'minimal', 'setup'] as $key) {
            $world->blocks[$key] = $this->block($world, $blocks, $key);
        }

        // The second year has no scenario of its own; ClassDemoSeeder fills it.
        if (config('demo.bulk')) {
            foreach (['ti2', 'ti2int', 'sib2'] as $key) {
                $world->blocks[$key] = $this->block($world, $blocks, $key);
                $world->blocks[$key]->update(['status' => BlockStatus::Active]);
            }
        }

        foreach (self::PROJECTS as $key => $projects) {
            foreach ($projects as [$title, $problem]) {
                $block = $world->blocks[$key];

                $head = $this->head($world, $block);

                $proposal = $world->at($world->startOf($key)->addWeek(), $world->lecturerFor($key), fn () => $proposals->propose(
                    $block,
                    $world->lecturerFor($key),
                    $this->proposalData($title, $problem),
                ));

                $world->at($world->startOf($key)->addWeeks(2), $head, fn () => $proposals->approve(
                    $proposal,
                    $head,
                    'Disetujui, silakan dikerjakan.',
                ));
            }
        }

        $this->newBlockProposals($world, $proposals);
        $world->blocks['new']->update(['status' => BlockStatus::Proposal]);
    }

    private function template(): ScheduleTemplate
    {
        $template = ScheduleTemplate::create([
            'name'        => 'PBL 16 Minggu (Standar)',
            'description' => 'Proposal, dua milestone, lalu sidang dan expo.',
            'total_weeks' => 16,
            'is_default'  => true,
        ]);

        foreach ([['Proposal', 4, 15], ['Milestone 1', 8, 20], ['Milestone 2', 12, 25], ['Sidang & Expo', 16, 40]] as $index => [$label, $week, $weight]) {
            $template->milestones()->create([
                'label'       => $label,
                'week_offset' => $week,
                'sort_order'  => $index + 1,
                'is_gate'     => true,
                'is_proposal' => $index === 0,
                'is_defense'  => $index === 3,
                'weight'      => $weight,
            ]);
        }

        return $template;
    }

    private function head(DemoWorld $world, PblBlock $block): User
    {
        return $world->user($block->study_program_id === $world->sib->id ? 'kaprodi.sib' : 'kaprodi');
    }

    private function block(DemoWorld $world, PblBlockService $service, string $key): PblBlock
    {
        $sib     = in_array($key, ['minimal', 'setup', 'sib2'], true);
        $level2  = in_array($key, ['ti2', 'ti2int', 'sib2'], true);
        $courses = $world->courses[($sib ? 'SIB' : 'TI').($level2 ? '2' : '')];
        $term    = $key === 'finished' ? $world->previousTerm : $world->currentTerm;

        $assignments = [];
        foreach ($courses as $index => $course) {
            $assignments[] = [
                'user_id'        => ($sib ? $world->user('lecturer5') : $world->user('lecturer'.($index + 1)))->id,
                'course_id'      => $course->id,
                'is_coordinator' => $index === 0,
            ];

            // lecturer1 to lecturer4 also teach in the other program.
            if ($sib && $key !== 'setup') {
                $assignments[] = ['user_id' => $world->user('lecturer'.($index + 1))->id, 'course_id' => $course->id, 'is_coordinator' => false];
            }
        }

        // A second lecturer on the first course grades the final milestone.
        if ($key !== 'setup') {
            $assignments[] = ['user_id' => $world->user('lecturer4')->id, 'course_id' => $courses[0]->id, 'is_coordinator' => false];
        }

        $head  = $world->user($sib ? 'kaprodi.sib' : 'kaprodi');
        $block = $world->at($world->startOf($key)->subWeek(), $head, fn () => $service->createWithTimeline([
            'study_program_id'      => $sib ? $world->sib->id : $world->ti->id,
            'academic_term_id'      => $term->id,
            'schedule_template_id'  => $world->template->id,
            'coordinator_id'        => $world->user(match (true) {
                $key === 'new' => 'kaprodi',
                $sib           => 'coordinator.sib',
                default        => 'coordinator',
            })->id,
            'name'                  => match ($key) {
                'finished', 'running' => 'PBL TI '.$term->name,
                'new'      => 'PBL TI Kelas Internasional '.$term->name,
                'minimal'  => 'PBL SIB '.$term->name,
                'setup'    => 'PBL SIB Kelas Lanjutan '.$term->name,
                'ti2'      => 'PBL TI Tingkat 2 '.$term->name,
                'ti2int'   => 'PBL TI Tingkat 2 Kelas Internasional '.$term->name,
                'sib2'     => 'PBL SIB Tingkat 2 '.$term->name,
            },
            'description'           => 'Blok PBL terpadu untuk mata kuliah semester '.($level2 ? 3 : 5).'.',
            'max_teams_per_project' => 3,
            'course_ids'            => array_map(fn ($course) => $course->id, $courses),
            'lecturer_assignments'  => $assignments,
        ]));

        if (isset(DemoWorld::COHORTS[$key])) {
            // The running block holds two classes. Each is half the cohort, so no team of five spans both.
            $classes = match ($key) {
                'running' => ['TI-3A', 'TI-3B'],
                'new'     => ['TI-3I'],
                'minimal' => ['SIB-3A'],
                default   => ['TI-3B'],
            };
            $ids = array_map(fn (User $user) => $user->id, $world->cohort($key));

            foreach (array_chunk($ids, intdiv(count($ids), count($classes))) as $index => $members) {
                $service->enrollStudents($block, $members, $service->classNamed($block, $classes[$index]));
            }
        }

        return $block;
    }

    private function proposalData(string $title, string $problem, array $extra = []): array
    {
        return $extra + [
            'title'             => $title,
            'description'       => $title.' berbasis web untuk mitra di lingkungan kampus.',
            'type'              => ProjectType::Internal,
            'sharing_mode'      => ProjectSharingMode::Exclusive,
            'max_team_size'     => 5,
            'max_teams'         => 1,
            'problem_statement' => $problem,
            'expected_outcome'  => 'Aplikasi yang dipakai pengguna sasaran beserta dokumentasinya.',
        ];
    }

    /** One proposal for every proposal status, from a lecturer and students; one is with an industry partner. */
    private function newBlockProposals(DemoWorld $world, ProposalService $service): void
    {
        $block    = $world->blocks['new'];
        $lecturer = $world->user('lecturer2');
        $reviewer = $world->user('kaprodi');
        $students = $world->cohort('new');
        $industry = [
            'type'             => ProjectType::Industry,
            'industry_partner' => 'PT Contoh Nusantara Digital',
            'mentor_name'      => 'Pembimbing Mitra Demo',
            'mentor_contact'   => 'mitra@'.DemoWorld::DOMAIN,
        ];

        $rows = [
            // title, problem, proposer, status, project status, review note, extra
            ['Aplikasi Jadwal Laboratorium', 'Jadwal praktikum sulit dicek di luar lab.', $lecturer, ProposalStatus::Approved, null, 'Disetujui.', []],
            ['Sistem Pelacakan Pengiriman Sampel', 'Status sampel uji tidak bisa dipantau pelanggan.', $students[12], ProposalStatus::UnderReview, ProjectStatus::Reviewing, 'Sedang dibahas dengan mitra.', $industry],
            ['Chatbot Informasi PKL', 'Pertanyaan yang sama soal PKL dijawab berulang kali.', $students[0], ProposalStatus::Submitted, null, null, []],
            ['Game Edukasi Keamanan Siber', 'Materi keamanan terasa abstrak bagi mahasiswa baru.', $students[3], ProposalStatus::Rejected, null, 'Ruang lingkup terlalu luas untuk satu semester.', []],
            ['Marketplace Jasa Mahasiswa', 'Jasa mahasiswa dipromosikan lewat grup tanpa rekam jejak.', $students[5], ProposalStatus::RevisionRequested, ProjectStatus::Proposed, 'Perjelas pengguna sasaran dan batasan transaksi.', []],
            ['Inventaris Alat Bengkel', 'Alat yang dipinjam sering tidak kembali tepat waktu.', $students[9], ProposalStatus::Draft, ProjectStatus::Draft, null, []],
        ];

        foreach ($rows as $index => [$title, $problem, $proposer, $status, $projectStatus, $notes, $extra]) {
            $when = $world->startOf('new')->addDays($index);

            /** @var ProjectProposal $proposal */
            $proposal = $world->at($when, $proposer, fn () => $service->propose($block, $proposer, $this->proposalData($title, $problem, $extra)));

            if ($status === ProposalStatus::Draft) {
                // Proposing always submits; no service path leads to a draft.
                $proposal->update(['status' => $status, 'submitted_at' => null]);
            } elseif ($status !== ProposalStatus::Submitted) {
                $world->at($when->copy()->addWeek(), $reviewer, fn () => $service->review($proposal, $reviewer, $status, $notes));
            }

            if ($projectStatus) {
                $proposal->project->update(['status' => $projectStatus]);
            }
        }
    }
}

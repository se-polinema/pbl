<?php

namespace Database\Seeders\Demo;

use App\Enums\AuthProvider;
use App\Enums\EvidenceType;
use App\Enums\GateStatus;
use App\Enums\LogbookStatus;
use App\Enums\MilestoneStatus;
use App\Enums\ProjectStatus;
use App\Enums\TaskColumn;
use App\Enums\TaskPriority;
use App\Models\Logbook;
use App\Models\LogbookEvidence;
use App\Models\Milestone;
use App\Models\MilestoneGate;
use App\Models\PblBlock;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use App\Services\DeliverableService;
use App\Services\MilestoneService;
use App\Services\PblBlockService;
use App\Services\ProposalService;
use App\Services\TeamService;
use App\Enums\NoActivityReason;
use App\Enums\ReviewDecision;
use App\Enums\ReviewState;
use App\Models\LogbookActivity;
use App\Models\LogbookDayMark;
use App\Models\LogbookReview;
use App\Models\LogbookReviewExpectation;
use App\Models\LogbookSubmission;
use App\Support\Access\Scope;
use App\Support\BlockCalendar;
use Carbon\CarbonImmutable;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Fills every class of the current term up to five teams, so the class overview
 * has something to compare (config demo.bulk). Logbooks and tasks are inserted
 * directly: going through their services would take minutes.
 */
class ClassDemoSeeder extends Seeder
{
    use GuardsEnvironment;

    /** Classes per block. TI-2I and TI-3I are the international ones. */
    private const CLASSES = [
        'running' => ['TI-3A', 'TI-3B', 'TI-3C', 'TI-3D', 'TI-3E', 'TI-3F', 'TI-3G', 'TI-3H'],
        'new'     => ['TI-3I'],
        'minimal' => ['SIB-3A', 'SIB-3B', 'SIB-3C'],
        'ti2'     => ['TI-2A', 'TI-2B', 'TI-2C', 'TI-2D', 'TI-2E', 'TI-2F', 'TI-2G', 'TI-2H'],
        'ti2int'  => ['TI-2I'],
        'sib2'    => ['SIB-2A', 'SIB-2B', 'SIB-2C'],
    ];

    private const TEAMS_PER_CLASS = 5;

    /** Bulk students are numbered from here, after those of DemoCondition. */
    private const FIRST_STUDENT = 101;

    /** Weeks of the term that have ended: the blocks are in week 10. */
    private const WEEKS = 9;

    private const MIDDLE_NAMES = ['Ayu', 'Bagus', 'Dwi', 'Nur', 'Sri', 'Tri'];

    private const TEAM_NAMES = ['Arjuna', 'Bima', 'Cakra', 'Dewaruci', 'Eka Dasa'];

    private const PRODUCTS = ['Sistem Informasi', 'Aplikasi', 'Portal', 'Dasbor', 'Platform', 'Layanan Daring', 'Katalog'];

    private const DOMAINS = [
        'Perpustakaan', 'Klinik Kampus', 'Parkir', 'Kantin', 'Beasiswa', 'Magang', 'Laboratorium', 'Alumni',
        'Bank Sampah', 'Posyandu', 'Koperasi', 'Unit Kegiatan Mahasiswa', 'Inventaris', 'Surat Menyurat', 'Wisata Desa',
        'Penyewaan Alat', 'Donasi',
    ];

    /**
     * How a team is doing, by the open milestones of a level-2 block: the last
     * entry stands for the one open milestone of the level-3 blocks.
     */
    private const DELIVERABLES = [
        'on_track'       => ['accepted', 'accepted', 'submitted'],
        'waiting_review' => ['accepted', 'submitted', 'submitted'],
        'behind'         => ['accepted', 'revision', 'revision'],
        'just_started'   => [null, null, null],
    ];

    /** Tasks of a team per column. */
    private const TASKS = [
        'on_track'       => ['done' => 4, 'in_progress' => 1, 'review' => 1],
        'waiting_review' => ['done' => 3, 'review' => 2, 'todo' => 1],
        'behind'         => ['done' => 1, 'in_progress' => 2, 'todo' => 3],
        'just_started'   => ['todo' => 3],
    ];

    private const TASK_TITLES = ['Wawancara pengguna', 'Menyusun kebutuhan', 'Merancang basis data', 'Membuat wireframe', 'Halaman masuk', 'Modul laporan'];

    private DemoWorld $world;

    /** @var array<string, list<array>> rows waiting to be inserted, per table */
    private array $rows = [];

    private int $student = self::FIRST_STUDENT;

    private int $team = 0;

    /** @var array<string, BlockCalendar> */
    private array $calendars = [];

    public function run(DemoWorld $world, PblBlockService $blocks, TeamService $teams, ProposalService $proposals, DeliverableService $deliverables, MilestoneService $milestones): void
    {
        $this->guardEnvironment();

        if (! config('demo.bulk')) {
            return;
        }

        $this->world = $world;
        $hash = Hash::make($world->password);

        foreach (self::CLASSES as $key => $classes) {
            $block = $world->blocks[$key];
            $added = [];

            foreach ($classes as $position => $name) {
                $class = $blocks->classNamed($block, $name);
                $existing = Team::where('class_group_id', $class->id)->count();

                for ($number = $existing; $number < self::TEAMS_PER_CLASS; $number++) {
                    $members = $this->students($hash, $block, 4 + ($position + $number) % 2);
                    $blocks->enrollStudents($block, array_map(fn (User $user) => $user->id, $members), $class);
                    $added[] = $this->team($key, $block, 'Tim '.self::TEAM_NAMES[$number].' '.$name, $members, $teams, $proposals);
                }
            }

            // The international level-3 block is still taking proposals: no work yet.
            if ($key !== 'new') {
                $this->progress($key, $block, $added, $deliverables, $milestones);
            }

            $this->analyze();
        }
    }

    /**
     * Statistics for the tables this seeder fills. A seed inside a transaction
     * gets none from PostgreSQL itself, and the inserts then scan their parents.
     */
    private function analyze(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ANALYZE');
        }
    }

    /** Inserts the waiting rows, parents before children; held for one team, as all of them outgrow the memory limit. */
    private function flush(): void
    {
        foreach ($this->rows as $model => $rows) {
            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table((new $model)->getTable())->insert($chunk);
            }
        }

        $this->rows = [];
    }

    /** @return list<User> */
    private function students(string $hash, PblBlock $block, int $count): array
    {
        $students = [];

        for ($i = 0; $i < $count; $i++, $this->student++) {
            $index = $this->student - self::FIRST_STUDENT;
            $first = IdentityDemoSeeder::FIRST_NAMES[$index % count(IdentityDemoSeeder::FIRST_NAMES)];
            $last = IdentityDemoSeeder::LAST_NAMES[intdiv($index, count(IdentityDemoSeeder::FIRST_NAMES)) % count(IdentityDemoSeeder::LAST_NAMES)];
            $middle = self::MIDDLE_NAMES[intdiv($index, 160) % count(self::MIDDLE_NAMES)];

            $students[] = IdentityDemoSeeder::account($this->world, $hash, 'student'.$this->student, 'student', [
                'name'             => "{$first} {$middle} {$last}",
                'nim'              => DemoWorld::nim($this->student),
                'auth_provider'    => AuthProvider::Siakad,
                'study_program_id' => $block->study_program_id,
            ]);
            // Later seeders notify every account of the world; hundreds of these need none.
            unset($this->world->users['student'.$this->student]);
        }

        return $students;
    }

    /**
     * A full team with its own approved project.
     *
     * @param  list<User>  $members
     * @return array{team: Team, members: list<User>, profile: string, number: int}
     */
    private function team(string $key, PblBlock $block, string $name, array $members, TeamService $service, ProposalService $proposals): array
    {
        $number = $this->team++;
        $start = $this->world->startOf($key);
        // lecturer1 to lecturer3 take turns proposing.
        $lecturer = $this->world->user('lecturer'.(1 + $number % 3));
        $coordinator = $this->world->user($block->study_program_id === $this->world->sib->id ? 'coordinator.sib' : 'coordinator');

        $product = self::PRODUCTS[$number % count(self::PRODUCTS)];
        $domain = self::DOMAINS[$number % count(self::DOMAINS)];
        $title = "{$product} {$domain}";

        $proposal = $this->world->at($start->copy()->addWeek(), $lecturer, fn () => $proposals->propose($block, $lecturer, [
            'title'             => $title,
            'description'       => $title.' berbasis web untuk mitra di lingkungan kampus.',
            'problem_statement' => 'Pengelolaan '.Str::lower($domain).' masih dicatat manual.',
            'expected_outcome'  => 'Aplikasi yang dipakai pengguna sasaran beserta dokumentasinya.',
        ]));
        $this->world->at($start->copy()->addWeeks(2), $coordinator, fn () => $proposals->approve($proposal, $coordinator, 'Disetujui, silakan dikerjakan.'));

        $team = $this->world->at($start->copy()->addWeeks(2), $members[0], function () use ($service, $block, $name, $members, $proposal, $number) {
            $team = $service->create($block, $members[0], ['name' => $name, 'code' => sprintf('K-%03d', $number + 1)]);

            foreach (array_slice($members, 1) as $member) {
                $service->join($team, $member);
            }

            $service->assignProject($team, $proposal->project);

            return $team;
        });
        $proposal->project->update(['status' => ProjectStatus::Active]);

        $profiles = array_keys(self::DELIVERABLES);

        return ['team' => $team, 'members' => $members, 'profile' => $profiles[$number % count($profiles)], 'number' => $number];
    }

    /** Gates, deliverables, logbooks and tasks of the teams added to one block. */
    private function progress(string $key, PblBlock $block, array $added, DeliverableService $deliverables, MilestoneService $milestones): void
    {
        $all = $block->milestones()->get();

        // Level-2 blocks exist for this seeder only, so their first milestones are opened here.
        $open = in_array($key, ['ti2', 'ti2int', 'sib2'], true)
            ? $all->take(3)
            : $all->where('status', MilestoneStatus::Open);
        $closed = $all->where('status', MilestoneStatus::Closed);

        // Creates the pending gates of the new teams.
        foreach ($open as $milestone) {
            $this->world->at($milestone->due_date->copy()->subWeeks(3), $this->world->user('lecturer1'), fn () => $milestones->openMilestone($milestone));
        }

        foreach ($added as ['team' => $team, 'members' => $members, 'profile' => $profile, 'number' => $number]) {
            $lecturer = $this->reviewer($team, $number);

            // A closed milestone has every team approved.
            foreach ($closed as $milestone) {
                MilestoneGate::create(['milestone_id' => $milestone->id, 'team_id' => $team->id, 'status' => GateStatus::Pending]);
                $this->deliver($team, $members[0], $lecturer, $milestone, 'accepted', $deliverables, $milestones);
            }

            foreach ($open->values() as $index => $milestone) {
                // With one open milestone, the last column applies.
                $state = self::DELIVERABLES[$profile][count(self::DELIVERABLES[$profile]) - $open->count() + $index];

                if ($state !== null) {
                    $this->deliver($team, $members[0], $lecturer, $milestone, $state, $deliverables, $milestones);
                }
            }

            $this->logbooks($key, $team, $members, $profile, $number);
            $this->tasks($key, $team, $members, $all, $profile);
            $this->flush();
        }
    }

    private function deliver(Team $team, User $leader, User $lecturer, Milestone $milestone, string $state, DeliverableService $deliverables, MilestoneService $milestones): void
    {
        $due = $milestone->due_date->copy()->setTime(12, 0);

        $deliverable = $this->world->at($due->copy()->subDays(3), $leader, fn () => $deliverables->submit($team, $milestone, $leader, [
            'title'       => $milestone->label.' '.$team->name,
            'description' => 'Dokumen dan demo '.Str::lower($milestone->label).' dari '.$team->name.'.',
        ]));

        if ($state === 'submitted') {
            return;
        }

        $this->world->at($due, $lecturer, function () use ($deliverable, $team, $lecturer, $milestone, $state, $deliverables, $milestones) {
            $gate = $team->gates()->where('milestone_id', $milestone->id)->firstOrFail();

            if ($state === 'accepted') {
                $deliverables->accept($deliverable, $lecturer);
                $milestones->approveGate($gate, $lecturer, 'Disetujui untuk lanjut.');
            } else {
                $deliverables->requestRevision($deliverable, $lecturer, 'Lengkapi analisis dan bukti pengujian.');
                $milestones->rejectGate($gate, $lecturer, 'Menunggu revisi deliverable.');
            }
        });
    }

    /**
     * On track: every week verified. Waiting for review: every week handed in,
     * the last two not yet looked at by everyone. Behind: stopped after a few
     * weeks, then one returned. Just started: two weeks and a draft.
     */
    private function logbooks(string $key, Team $team, array $members, string $profile, int $number): void
    {
        $block = $this->world->blocks[$key];
        $calendar = $this->calendars[$key] ??= BlockCalendar::for($block);
        $reviewers = app(Scope::class)->reviewersOf($team->setRelation('block', $block));

        foreach ($members as $position => $member) {
            $weeks = match ($profile) {
                'on_track'       => array_fill_keys(range(1, self::WEEKS), LogbookStatus::Verified),
                'waiting_review' => array_fill_keys(range(1, self::WEEKS - 2), LogbookStatus::Verified)
                    + [self::WEEKS - 1 => LogbookStatus::Submitted, self::WEEKS => LogbookStatus::Submitted],
                'behind'         => array_fill_keys(range(1, $last = 2 + $number % 3 + $position % 3), LogbookStatus::Verified)
                    + [$last + 1 => LogbookStatus::NeedsRevision],
                'just_started'   => [1 => LogbookStatus::Verified, 2 => LogbookStatus::Submitted, self::WEEKS => LogbookStatus::Draft],
            };

            foreach ($weeks as $week => $status) {
                $monday = CarbonImmutable::parse($this->world->startOf($key)->addWeeks($week - 1)->toDateString());
                $this->week($team, $member, $calendar, $monday, $week, $position, $status, $reviewers, $number);
            }
        }
    }

    private function week(Team $team, User $member, BlockCalendar $calendar, CarbonImmutable $monday, int $week, int $position, LogbookStatus $status, Collection $reviewers, int $number): void
    {
        $written = Carbon::parse($monday->addDays(4)->setTime(16, 0))->min($this->world->now);
        $handedIn = $status !== LogbookStatus::Draft;

        $id = $this->row(Logbook::class, $written, [
            'team_id'      => $team->id,
            'user_id'      => $member->id,
            'milestone_id' => $calendar->milestoneFor($monday)?->id,
            'week_start'   => $monday->toDateString(),
            'status'       => $status->value,
            'submitted_at' => $handedIn ? $written : null,
            'locked_at'    => $handedIn ? $written : null,
        ]);

        $hours = 3 + ($week + $position) % 4;
        $part = floor($hours * 2 / 3) / 2;
        $description = 'Mengerjakan '.Str::lower(self::TASK_TITLES[($week + $position) % count(self::TASK_TITLES)]).' dan mencatat hasilnya.';
        $snapshot = ['activities' => [], 'marks' => []];

        foreach ([$part, null, $part, null, $hours - 2 * $part] as $offset => $worked) {
            $day = $monday->addDays($offset)->toDateString();
            $when = Carbon::parse($monday->addDays($offset)->setTime(16, 0))->min($this->world->now);

            if ($worked === null) {
                $this->row(LogbookDayMark::class, $when, ['logbook_id' => $id, 'mark_date' => $day, 'reason' => NoActivityReason::FullClassDay->value]);
                $snapshot['marks'][] = ['date' => $day, 'reason' => NoActivityReason::FullClassDay->value, 'note' => null, 'is_late' => false];

                continue;
            }

            $activity = $this->row(LogbookActivity::class, $when, [
                'logbook_id' => $id, 'activity_date' => $day, 'description' => $description, 'hours' => $worked,
            ]);
            $evidences = [];

            if ($offset === 0) {
                $ref = 'https://docs.demo.test/'.$team->code.'/minggu-'.$week;
                $evidence = $this->row(LogbookEvidence::class, $when, [
                    'logbook_id' => $id, 'logbook_activity_id' => $activity, 'type' => EvidenceType::Url->value, 'ref' => $ref,
                ]);
                $evidences[] = ['id' => $evidence, 'type' => EvidenceType::Url->value, 'ref' => $ref];
            }

            $snapshot['activities'][] = ['id' => $activity, 'date' => $day, 'description' => $description, 'hours' => (float) $worked, 'task_id' => null, 'is_late' => false, 'evidences' => $evidences];
        }

        if (! $handedIn) {
            return;
        }

        $this->row(LogbookSubmission::class, $written, [
            'logbook_id' => $id, 'version' => 1, 'submitted_at' => $written, 'snapshot' => json_encode($snapshot),
        ]);

        // One lecturer of the class asks for a revision, or has looked at a waiting week.
        $one = $reviewers[($number + $week) % $reviewers->count()];
        $due = $written->copy()->addDays(7);

        foreach ($reviewers as $reviewer) {
            $decision = match (true) {
                $status === LogbookStatus::Verified => ReviewDecision::Approve,
                $status === LogbookStatus::NeedsRevision && $reviewer->is($one) => ReviewDecision::RequestRevision,
                default => null,
            };
            $reviewed = $decision !== null || ($status === LogbookStatus::Submitted && $week % 2 === 0 && $reviewer->is($one));
            $at = $written->copy()->addDays(3)->min($this->world->now);

            if ($reviewed) {
                $this->row(LogbookReview::class, $at, [
                    'logbook_id' => $id,
                    'reviewer_id' => $reviewer->id,
                    'version' => 1,
                    'decision' => $decision?->value,
                    'comment' => match ($decision) {
                        ReviewDecision::RequestRevision => 'Uraian kegiatan belum menjelaskan hasil yang dicapai.',
                        null => 'Sudah dibaca.',
                        default => null,
                    },
                ]);
            }

            $this->row(LogbookReviewExpectation::class, $written, [
                'logbook_id' => $id,
                'lecturer_id' => $reviewer->id,
                'due_at' => $due,
                'state' => ($reviewed ? ReviewState::ReviewedOnTime : ($due->lt($this->world->now) ? ReviewState::Missed : ReviewState::Pending))->value,
                'reviewed_at' => $reviewed ? $at : null,
            ]);
        }
    }

    private function tasks(string $key, Team $team, array $members, Collection $milestones, string $profile): void
    {
        $number = 0;

        foreach (self::TASKS[$profile] as $column => $count) {
            for ($order = 0; $order < $count; $order++, $number++) {
                $done = $column === TaskColumn::Done->value;

                $this->row(Task::class, $this->world->startOf($key)->addWeeks(3), [
                    'team_id'        => $team->id,
                    'milestone_id'   => $milestones[$done ? 1 : 2]->id,
                    'title'          => self::TASK_TITLES[$number % count(self::TASK_TITLES)],
                    'column'         => $column,
                    'sort_order'     => $order,
                    'assigned_to_id' => $members[$number % count($members)]->id,
                    // Teams that are behind are also late.
                    'due_date'       => $done ? null : $this->world->now->copy()->addDays($profile === 'behind' ? -3 : 7)->toDateString(),
                    'priority'       => TaskPriority::Medium->value,
                ]);
            }
        }
    }

    private function row(string $model, Carbon $when, array $values): string
    {
        $id = (string) Str::uuid7();
        $this->rows[$model][] = ['id' => $id] + $values + ['created_at' => $when, 'updated_at' => $when];

        return $id;
    }

    /** The lecturers of a class take turns reviewing its teams. */
    private function reviewer(Team $team, int $number): User
    {
        $reviewers = $this->world->reviewersOf($team->classGroup->name);

        return $reviewers[$number % count($reviewers)];
    }
}

<?php

namespace Database\Seeders\Demo;

use App\Enums\BlockStatus;
use App\Enums\EvidenceType;
use App\Enums\EvidenceVerificationStatus;
use App\Enums\GitHost;
use App\Enums\LogbookStatus;
use App\Enums\NoActivityReason;
use App\Enums\ReviewDecision;
use App\Models\Commit;
use App\Models\Logbook;
use App\Models\Team;
use App\Models\User;
use App\Services\LogbookService;
use App\Support\Access\Scope;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class LogbookDemoSeeder extends Seeder
{
    use GuardsEnvironment;

    private const ACTIVITIES = [
        'Mewawancarai calon pengguna dan merangkum kebutuhan.',
        'Menyusun diagram relasi entitas dan kamus data.',
        'Membuat rancangan antarmuka untuk alur utama.',
        'Mengimplementasikan modul autentikasi dan hak akses.',
        'Membangun halaman daftar data beserta pencarian.',
        'Menulis pengujian untuk layanan inti.',
        'Memperbaiki temuan dari sesi bimbingan.',
        'Menyiapkan data contoh dan dokumentasi pemasangan.',
        'Mengintegrasikan laporan dan ekspor data.',
        'Menguji aplikasi bersama pengguna sasaran.',
    ];

    private DemoWorld $world;

    private LogbookService $service;

    private Scope $scope;

    public function run(DemoWorld $world, LogbookService $service, Scope $scope): void
    {
        $this->guardEnvironment();
        [$this->world, $this->service, $this->scope] = [$world, $service, $scope];

        // Commit evidence is checked by a queued job; here it has to run now,
        // while the fake git provider of the seeder is still bound.
        $queue = config('queue.default');
        config(['queue.default' => 'sync']);

        // A finished block takes no entries, so it is open while they are written.
        $finished = $world->blocks['finished'];
        $status = $finished->status;
        $finished->update(['status' => BlockStatus::Active]);

        $this->leadingTeam();

        // Week => status for the other running teams, each further behind than the last.
        $plans = [
            1 => [1 => LogbookStatus::Verified, 2 => LogbookStatus::Verified, 4 => LogbookStatus::Verified, 6 => LogbookStatus::Verified, 9 => LogbookStatus::Submitted],
            2 => [1 => LogbookStatus::Verified, 3 => LogbookStatus::Verified, 8 => LogbookStatus::Submitted],
            3 => [2 => LogbookStatus::Verified, 9 => LogbookStatus::Submitted],
        ];

        foreach ($plans as $index => $weeks) {
            $team = $world->teams['running'][$index];

            foreach ($team->users as $member) {
                foreach ($weeks as $week => $state) {
                    $this->week('running', $team, $member, $week, $state, 4);
                }
            }
        }

        foreach ($world->teams['finished'] as $team) {
            foreach ($team->users as $position => $member) {
                foreach ([2, 6, 10, 14] as $week) {
                    $this->week('finished', $team, $member, $week, LogbookStatus::Verified, 5 + ($position === 0 ? 2 : 0));
                }
            }
        }

        foreach ($world->teams['minimal'] as $team) {
            foreach ($team->users as $member) {
                $this->week('minimal', $team, $member, 6, LogbookStatus::Verified, 4);
                $this->week('minimal', $team, $member, 9, LogbookStatus::Submitted, 4);
            }
        }

        $finished->update(['status' => $status]);
        config(['queue.default' => $queue]);

        // Weeks nobody looked at in time are recorded as missed (LOG-27b).
        Artisan::call('logbooks:mark-missed-reviews');
    }

    /** The team with a repository, a strong student and a weak one. */
    private function leadingTeam(): void
    {
        $team    = $this->world->teams['running'][0];
        $members = $team->users()->orderBy('team_members.id')->get();

        $verified = fn (int $from, int $to) => array_fill_keys(range($from, $to), LogbookStatus::Verified);

        $plans = [
            // hours, week => status, weeks with a commit
            [8, $verified(1, 8) + [9 => LogbookStatus::Submitted, 10 => LogbookStatus::Draft], [3, 7]],
            [5, $verified(1, 7) + [8 => LogbookStatus::Submitted, 9 => LogbookStatus::Draft], [7]],
            [5, $verified(1, 6) + [7 => LogbookStatus::NeedsRevision, 8 => LogbookStatus::Submitted], [3]],
            [4, $verified(1, 8), []],
            [2, $verified(1, 2) + [6 => LogbookStatus::NeedsRevision], []],
        ];

        $first = null;

        foreach ($plans as $position => [$hours, $weeks, $commits]) {
            foreach ($weeks as $week => $status) {
                $logbook = $this->week(
                    'running', $team, $members[$position], $week, $status, $hours,
                    in_array($week, $commits, true),
                    // The third member's commit is missing from the repository, so its check fails.
                    $position !== 2,
                    // The weak student records a week late; the second was asked to revise one and did.
                    late: $position === 4 && $week === 2,
                    revised: $position === 1 && $week === 6,
                );
                $first ??= $logbook;
            }
        }

        // A lecturer's manual check of evidence has no service yet.
        $first->evidences()->first()->update([
            'verification_status' => EvidenceVerificationStatus::Manual,
            'verified_by_id'      => $this->world->user('lecturer1')->id,
            'verified_at'         => $this->world->now,
        ]);
    }

    private function week(
        string $key,
        Team $team,
        User $member,
        int $week,
        LogbookStatus $status,
        float $hours,
        bool $withCommit = false,
        bool $commitExists = true,
        bool $late = false,
        bool $revised = false,
    ): Logbook {
        $monday = $this->world->startOf($key)->addWeeks($week - 1);
        // Three days of work and two of classes only.
        $part = floor($hours * 2 / 3) / 2;
        $logbook = null;

        foreach ([$part, null, $part, null, $hours - 2 * $part] as $offset => $worked) {
            $day = $monday->copy()->addDays($offset);

            if ($day->gt($this->world->now)) {
                break;
            }

            // Written the same evening, or for the late week a week afterwards.
            $written = $day->copy()->setTime(16, 0)->addWeeks($late ? 1 : 0);

            $this->world->at($written, $member, function () use ($team, $member, $day, $worked, $week, $offset, $withCommit, $commitExists, $monday, &$logbook) {
                if ($worked === null) {
                    $logbook = $this->service->markDay($team, $member, [
                        'mark_date' => $day->toDateString(),
                        'reason' => $week % 5 === 0 && $offset === 1 ? NoActivityReason::Sick : NoActivityReason::FullClassDay,
                    ])->logbook;

                    return;
                }

                $activity = $this->service->addActivity($team, $member, [
                    'activity_date' => $day->toDateString(),
                    'description' => self::ACTIVITIES[($week - 1 + intdiv($offset, 2)) % count(self::ACTIVITIES)],
                    'hours' => $worked,
                ]);
                $logbook = $activity->logbook;

                if ($offset === 0) {
                    $this->service->addEvidence($activity, $withCommit
                        ? $this->commit($team, $member, $monday->copy()->addDays(2), $commitExists)
                        : ['type' => EvidenceType::Url, 'ref' => 'https://docs.demo.test/'.$team->code.'/minggu-'.$week]);
                }
            });
        }

        $logbook = Logbook::findOrFail($logbook->id);

        if ($status === LogbookStatus::Draft) {
            return $logbook;
        }

        $friday = $monday->copy()->addDays(4)->setTime(17, 0)->addWeeks($late ? 1 : 0);
        $submit = fn (Carbon $when) => $this->world->at($when, $member, fn () => $this->service->submitWeek($logbook->fresh()->setRelation('team', $team)));
        $review = fn (User $reviewer, Carbon $when, array $data) => $this->world->at($when, $reviewer, fn () => $this->service->addReview($logbook->fresh()->setRelation('team', $team), $reviewer, $data));
        $submit($friday);

        $reviewers = $this->scope->reviewersOf($team->setRelation('block', $this->world->blocks[$key]));
        // Spreads the teams of a block over its lecturers.
        $one = $reviewers[array_search($team, $this->world->teams[$key], true) % $reviewers->count()];

        if ($revised) {
            $review($one, $friday->copy()->addDay(), ['decision' => ReviewDecision::RequestRevision->value, 'comment' => 'Lengkapi hasil yang dicapai pada hari pertama.']);
            $submit($friday->copy()->addDays(2));
        }

        match ($status) {
            LogbookStatus::Verified => $reviewers->each(fn (User $reviewer, int $i) => $review(
                $reviewer, $friday->copy()->addDays(3)->addHours($i), ['decision' => ReviewDecision::Approve->value],
            )),
            LogbookStatus::NeedsRevision => $review($one, $friday->copy()->addDays(3), [
                'decision' => ReviewDecision::RequestRevision->value,
                'comment' => 'Uraian kegiatan belum menjelaskan hasil yang dicapai.',
            ]),
            // Some waiting weeks already have a comment, so that coverage shows.
            default => $week % 2 === 0
                ? $review($one, $friday->copy()->addDays(2), ['comment' => 'Sudah dibaca. Sertakan tautan hasil pada minggu berikutnya.'])
                : null,
        };

        return $logbook;
    }

    /** @return array evidence data for a commit, registered with the fake Git provider when it exists */
    private function commit(Team $team, User $member, Carbon $committedAt, bool $exists): array
    {
        $repository = $team->repositories()->firstOrFail();
        $hash       = sha1("demo-{$team->code}-{$member->nim}-{$committedAt->toDateString()}");
        $data       = [
            'author_email' => $member->email,
            'author_name'  => $member->name,
            'message'      => 'feat: lanjutkan modul '.$team->code,
            'committed_at' => $committedAt->setTime(14, 0)->toIso8601String(),
        ];

        if ($exists) {
            $this->world->git->seed($repository->url, $hash, $data + ['hash' => $hash]);
            // Nothing synchronizes commits yet, so the rows are written directly.
            Commit::create(['repository_id' => $repository->id, 'hash' => $hash, 'committed_at' => $committedAt] + $data);
        }

        return ['type' => EvidenceType::GitCommit, 'commit_hash' => $hash, 'provider' => GitHost::Github->value];
    }
}

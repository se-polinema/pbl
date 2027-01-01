<?php

namespace Database\Seeders\Demo;

use App\Enums\EvidenceType;
use App\Enums\EvidenceVerificationStatus;
use App\Enums\GitHost;
use App\Enums\LogbookStatus;
use App\Models\Commit;
use App\Models\Team;
use App\Models\User;
use App\Services\LogbookService;
use Illuminate\Database\Seeder;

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

    public function run(DemoWorld $world, LogbookService $service): void
    {
        $this->guardEnvironment();

        // Commit evidence is checked by a queued job; here it has to run now,
        // while the fake git provider of the seeder is still bound.
        $queue = config('queue.default');
        config(['queue.default' => 'sync']);

        $this->leadingTeam($world, $service);

        // Week => status for the other running teams, each further behind than the last.
        $plans = [
            1 => [1 => LogbookStatus::Verified, 2 => LogbookStatus::Verified, 4 => LogbookStatus::Verified, 6 => LogbookStatus::Verified, 9 => LogbookStatus::Submitted],
            2 => [1 => LogbookStatus::Verified, 3 => LogbookStatus::Verified, 8 => LogbookStatus::Submitted],
            3 => [2 => LogbookStatus::Verified, 9 => LogbookStatus::Submitted],
        ];

        foreach ($plans as $index => $weeks) {
            $team = $world->teams['running'][$index];

            foreach ($team->users as $member) {
                foreach ($weeks as $week => $status) {
                    $this->entry($world, $service, 'running', $team, $member, $week, $status, 4);
                }
            }
        }

        foreach ($world->teams['finished'] as $team) {
            foreach ($team->users as $position => $member) {
                foreach ([2, 6, 10, 14] as $week) {
                    $this->entry($world, $service, 'finished', $team, $member, $week, LogbookStatus::Verified, 5 + ($position === 0 ? 2 : 0));
                }
            }
        }

        foreach ($world->teams['minimal'] as $team) {
            foreach ($team->users as $member) {
                $this->entry($world, $service, 'minimal', $team, $member, 6, LogbookStatus::Verified, 4);
                $this->entry($world, $service, 'minimal', $team, $member, 9, LogbookStatus::Submitted, 4);
            }
        }

        config(['queue.default' => $queue]);
    }

    /** The team with a repository, a strong student and a weak one. */
    private function leadingTeam(DemoWorld $world, LogbookService $service): void
    {
        $team    = $world->teams['running'][0];
        $members = $team->users()->orderBy('team_members.id')->get();

        $verified = fn (int $from, int $to) => array_fill_keys(range($from, $to), LogbookStatus::Verified);

        $plans = [
            // hours, week => status, weeks with a commit
            [8, $verified(1, 8) + [9 => LogbookStatus::Submitted, 10 => LogbookStatus::Draft], [3, 7]],
            [5, $verified(1, 7) + [8 => LogbookStatus::Submitted, 9 => LogbookStatus::Draft], [7]],
            [5, $verified(1, 6) + [7 => LogbookStatus::Rejected, 8 => LogbookStatus::Submitted], [3]],
            [4, $verified(1, 8), []],
            [2, $verified(1, 2) + [6 => LogbookStatus::Rejected], []],
        ];

        foreach ($plans as $position => [$hours, $weeks, $commits]) {
            foreach ($weeks as $week => $status) {
                $this->entry(
                    $world, $service, 'running', $team, $members[$position], $week, $status, $hours,
                    in_array($week, $commits, true),
                    // The third member's commit is missing from the repository, so its check fails.
                    $position !== 2,
                );
            }
        }

        // Sent back for revision; the review screens that write this arrive with the daily logbook.
        $members[3]->logbooks()->where('week', 8)->firstOrFail()->update(['status' => LogbookStatus::NeedsRevision]);

        // A lecturer's manual check of evidence has no service yet.
        $members[0]->logbooks()->where('week', 1)->first()->evidences()->first()->update([
            'verification_status' => EvidenceVerificationStatus::Manual,
            'verified_by_id'      => $world->user('lecturer1')->id,
            'verified_at'         => $world->now,
        ]);
    }

    private function entry(
        DemoWorld $world,
        LogbookService $service,
        string $key,
        Team $team,
        User $member,
        int $week,
        LogbookStatus $status,
        float $hours,
        bool $withCommit = false,
        bool $commitExists = true,
    ): void {
        // Week 1-4 belongs to the proposal, 5-8 to the first milestone and so on.
        $milestone = $world->blocks[$key]->milestones()->get()[min(3, intdiv($week - 1, 4))];
        $written   = $world->startOf($key)->addWeeks($week - 1)->addDays(4)->setTime(16, 0);

        $logbook = $world->at($written, $member, function () use ($world, $service, $team, $member, $milestone, $week, $status, $hours, $withCommit, $commitExists) {
            $logbook = $service->create($team, $member, $milestone, [
                'week'     => $week,
                'activity' => self::ACTIVITIES[($week - 1) % count(self::ACTIVITIES)],
                'hours'    => $hours,
            ]);

            $service->addEvidence($logbook, $withCommit
                ? $this->commit($world, $team, $member, $milestone->due_date->copy()->subDays(3), $commitExists)
                : ['type' => EvidenceType::Url, 'ref' => 'https://docs.demo.test/'.$team->code.'/minggu-'.$week]);

            return $status === LogbookStatus::Draft ? $logbook : $service->submit($logbook);
        });

        // Spreads the teams of a block over its course lecturers.
        $reviewer = $world->lecturerFor($key, array_search($team, $world->teams[$key], true) % 3);

        match ($status) {
            LogbookStatus::Verified => $world->at($written->copy()->addDays(3), $reviewer, fn () => $service->verify($logbook, $reviewer)),
            LogbookStatus::Rejected => $world->at($written->copy()->addDays(3), $reviewer, fn () => $service->reject($logbook, $reviewer, 'Uraian kegiatan belum menjelaskan hasil yang dicapai.')),
            default                 => null,
        };
    }

    /** @return array evidence data for a commit, registered with the fake Git provider when it exists */
    private function commit(DemoWorld $world, Team $team, User $member, \Carbon\Carbon $committedAt, bool $exists): array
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
            $world->git->seed($repository->url, $hash, $data + ['hash' => $hash]);
            // Nothing synchronizes commits yet, so the rows are written directly.
            Commit::create(['repository_id' => $repository->id, 'hash' => $hash, 'committed_at' => $committedAt] + $data);
        }

        return ['type' => EvidenceType::GitCommit, 'commit_hash' => $hash, 'provider' => GitHost::Github->value];
    }
}

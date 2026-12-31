<?php

namespace Database\Seeders\Demo;

use App\Enums\GitHost;
use App\Enums\TaskColumn;
use App\Enums\TaskPriority;
use App\Models\GitIdentity;
use App\Models\Repository;
use App\Models\Team;
use App\Services\ConsultationService;
use App\Services\TaskService;
use Illuminate\Database\Seeder;

class WorkspaceDemoSeeder extends Seeder
{
    use GuardsEnvironment;

    private const DONE_TASKS = ['Wawancara pengguna', 'Menyusun kebutuhan sistem', 'Merancang basis data', 'Membuat wireframe', 'Menyiapkan repositori', 'Halaman masuk dan profil'];

    public function run(DemoWorld $world, TaskService $tasks, ConsultationService $consultations): void
    {
        $this->guardEnvironment();

        foreach (['finished', 'running', 'minimal'] as $key) {
            foreach ($world->teams[$key] as $index => $team) {
                $this->tasks($world, $tasks, $key, $team, $index);
            }
        }

        $this->repository($world);
        $this->consultations($world, $consultations);
    }

    private function tasks(DemoWorld $world, TaskService $service, string $key, Team $team, int $index): void
    {
        $members    = $team->users()->orderBy('team_members.id')->get();
        $milestones = $world->blocks[$key]->milestones()->get();

        // Finished work, mostly by the leader; the weak student finishes nothing.
        $done = $key === 'running' ? max(1, 6 - $index * 2) : 6;
        foreach (array_slice(self::DONE_TASKS, 0, $done) as $number => $title) {
            $assignee = $members[$number % 3 === 2 ? 1 : 0];

            $world->at($world->startOf($key)->addWeeks(2 + $number), $assignee, fn () => $service->create($team, $milestones[$number < 3 ? 0 : 1], [
                'title'          => $title,
                'column'         => TaskColumn::Done,
                'priority'       => TaskPriority::Medium,
                'assigned_to_id' => $assignee->id,
            ]));
        }

        if ($key !== 'running') {
            return;
        }

        $open = [
            ['API laporan dan ekspor', TaskColumn::Todo, TaskPriority::High, 0, 5],
            ['Menulis panduan pengguna', TaskColumn::Todo, TaskPriority::Low, 4, 12],
            ['Integrasi notifikasi', TaskColumn::InProgress, TaskPriority::High, 0, -2],
            ['Halaman dasbor ringkasan', TaskColumn::InProgress, TaskPriority::Medium, 1, 3],
            ['Uji validasi formulir', TaskColumn::Review, TaskPriority::Medium, 2, 1],
        ];

        foreach ($open as [$title, $column, $priority, $member, $dueInDays]) {
            $world->at($world->now->copy()->subDays(5), $members[0], fn () => $service->create($team, $milestones[2], [
                'title'          => $title,
                'column'         => $column,
                'priority'       => $priority,
                'assigned_to_id' => $members[$member]->id,
                'due_date'       => $world->now->copy()->addDays($dueInDays)->toDateString(),
            ]));
        }
    }

    /** Only the first running team has linked a repository. Commits are added with the logbooks. */
    private function repository(DemoWorld $world): void
    {
        $team = $world->teams['running'][0];

        Repository::create([
            'team_id'        => $team->id,
            'provider'       => GitHost::Github,
            'url'            => 'https://git.demo.test/pbl/tim-garuda',
            'default_branch' => 'main',
        ]);

        foreach ($team->users as $member) {
            GitIdentity::create([
                'user_id'  => $member->id,
                'provider' => GitHost::Github,
                'username' => strstr($member->email, '@', true),
                'email'    => $member->email,
            ]);
        }
    }

    private function consultations(DemoWorld $world, ConsultationService $service): void
    {
        $schedule = function (string $key, int $team, int $course, int $milestone, int $days, string $topic) use ($world, $service) {
            $lecturer = $world->lecturerFor($key, $course);
            $when     = $world->now->copy()->addDays($days)->setTime(10, 0);

            return $world->at($when->copy()->subWeek(), $lecturer, fn () => $service->schedule(
                $world->teams[$key][$team],
                $lecturer,
                $world->blocks[$key]->milestones()->get()[$milestone],
                ['scheduled_at' => $when, 'topic' => $topic],
            ));
        };

        $held = [
            $schedule('running', 0, 0, 1, -21, 'Review kebutuhan dan rancangan awal'),
            $schedule('running', 1, 1, 1, -14, 'Normalisasi basis data'),
            $schedule('finished', 0, 2, 2, -200, 'Persiapan demo'),
        ];

        foreach ($held as $consultation) {
            $world->at($consultation->scheduled_at, $consultation->lecturer, fn () => $service->markHeld($consultation, [
                'duration_minutes' => 45,
                'notes'            => 'Progres sesuai rencana, perlu merapikan dokumentasi.',
                'action_items'     => ['Perbarui diagram relasi', 'Lengkapi skenario uji'],
            ]));
        }

        $schedule('running', 0, 0, 2, 3, 'Integrasi dan rencana pengujian');
        $schedule('running', 1, 1, 2, 5, 'Kinerja query dasbor');
        $schedule('running', 2, 2, 2, 6, 'Alur unggah foto kerusakan');
        $schedule('minimal', 0, 0, 3, 2, 'Persiapan sidang');

        $cancelled = $schedule('running', 3, 0, 2, 4, 'Pembagian tugas tim');
        $world->at($world->now->copy()->subDay(), $world->user('lecturer1'), fn () => $service->cancel($cancelled));
    }
}

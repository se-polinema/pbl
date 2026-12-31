<?php

namespace Database\Seeders\Demo;

use App\Enums\ProjectStatus;
use App\Enums\TeamJoinMode;
use App\Services\TeamService;
use Illuminate\Database\Seeder;

class TeamsDemoSeeder extends Seeder
{
    use GuardsEnvironment;

    private const NAMES = [
        'finished' => ['Tim Merapi', 'Tim Bromo', 'Tim Semeru', 'Tim Rinjani'],
        'running'  => ['Tim Garuda', 'Tim Elang', 'Tim Rajawali', 'Tim Cendrawasih'],
        'minimal'  => ['Tim Melati', 'Tim Kenanga'],
    ];

    private const SIZES = ['finished' => 4, 'running' => 5, 'minimal' => 3];

    public function run(DemoWorld $world, TeamService $service): void
    {
        $this->guardEnvironment();

        foreach (self::NAMES as $key => $names) {
            $block    = $world->blocks[$key];
            $projects = $block->projects()->where('status', ProjectStatus::Approved)->orderBy('id')->get();

            foreach (array_chunk($world->cohort($key), self::SIZES[$key]) as $index => $members) {
                $world->teams[$key][] = $world->at($world->startOf($key)->addWeeks(2), $members[0], function () use ($world, $service, $block, $projects, $key, $names, $index, $members) {
                    $team = $service->create($block, $members[0], [
                        'name'       => $names[$index],
                        'code'       => strtoupper($key[0]).'-0'.($index + 1),
                        'project_id' => $projects[$index]->id,
                    ]);

                    foreach (array_slice($members, 1) as $member) {
                        $service->join($team, $member);
                    }

                    $service->assignProject($team, $projects[$index]);

                    return $team;
                });

                if ($key === 'running') {
                    $projects[$index]->update(['status' => ProjectStatus::Active]);
                }
            }
        }

        $this->formingTeams($world, $service);
    }

    /** Self-formation still in progress; the rest of the cohort has no team yet. */
    private function formingTeams(DemoWorld $world, TeamService $service): void
    {
        $block    = $world->blocks['new'];
        $students = $world->cohort('new');

        $teams = [
            ['Tim Anggrek', array_slice($students, 0, 3), TeamJoinMode::Open],
            ['Tim Flamboyan', array_slice($students, 3, 2), TeamJoinMode::Open],
            ['Tim Teratai', array_slice($students, 5, 4), TeamJoinMode::LecturerAssign],
        ];

        foreach ($teams as $index => [$name, $members, $mode]) {
            $world->teams['new'][] = $world->at($world->startOf('new')->addWeeks(1), $members[0], function () use ($world, $service, $block, $name, $members, $mode, $index) {
                $team = $service->create($block, $members[0], ['name' => $name, 'code' => 'N-0'.($index + 1), 'join_mode' => $mode]);

                foreach (array_slice($members, 1) as $member) {
                    $mode === TeamJoinMode::Open
                        ? $service->join($team, $member)
                        : $service->assignMember($team, $member, $world->user('lecturer1'));
                }

                return $team;
            });
        }
    }
}

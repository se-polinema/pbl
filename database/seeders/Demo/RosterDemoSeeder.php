<?php

namespace Database\Seeders\Demo;

use App\Enums\AuthProvider;
use App\Enums\BlockStatus;
use App\Enums\StudentStatus;
use App\Enums\TeamStatus;
use App\Models\ClassGroup;
use App\Models\PblBlock;
use App\Models\Team;
use App\Models\User;
use App\Services\ClassRosterService;
use App\Services\PblBlockService;
use App\Services\StudentLeaveService;
use App\Services\TeamService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * What roster management needs to be tried out (PRD-17, with config demo.bulk):
 * second-year classes of the previous term to roll up, each with two teams that
 * worked together, a graduated fourth-year class, and students on leave and gone.
 */
class RosterDemoSeeder extends Seeder
{
    use GuardsEnvironment;

    /** Teams of each second-year class. */
    private const TEAMS = [
        'TI-2J' => ['Tim Lawu', 'Tim Kelud'],
        'TI-2K' => ['Tim Sindoro', 'Tim Sumbing'],
    ];

    private const TEAM_SIZE = 4;

    /** Numbered well after the bulk students of ClassDemoSeeder. */
    private const FIRST_STUDENT = 901;

    private int $student = self::FIRST_STUDENT;

    public function run(DemoWorld $world, PblBlockService $blocks, TeamService $teams, ClassRosterService $roster, StudentLeaveService $leave): void
    {
        $this->guardEnvironment();

        if (! config('demo.bulk')) {
            return;
        }

        $hash = Hash::make($world->password);
        $coordinator = $world->user('coordinator');
        $term = $world->previousTerm;
        $start = $world->startOf('finished');

        $block = PblBlock::create([
            'study_program_id' => $world->ti->id,
            'academic_term_id' => $term->id,
            'schedule_template_id' => $world->template->id,
            'coordinator_id' => null,
            'name' => 'PBL Tingkat 2 (semester lalu)',
            'status' => BlockStatus::Completed,
        ]);

        foreach (self::TEAMS as $name => $teamNames) {
            $class = $blocks->classNamed($block, $name);

            foreach ($teamNames as $teamName) {
                $members = $this->students($world, $hash, self::TEAM_SIZE);

                $world->at($start, $coordinator, fn () => $blocks->enrollStudents($block, array_map(fn (User $user) => $user->id, $members), $class));
                $team = $world->at($start->copy()->addWeek(), $members[0], function () use ($teams, $block, $teamName, $members) {
                    $team = $teams->create($block, $members[0], ['name' => $teamName]);

                    foreach (array_slice($members, 1) as $member) {
                        $teams->join($team, $member);
                    }

                    return $team;
                });
                $team->update(['status' => TeamStatus::Completed]);
            }

            // One class has a student on academic leave, the other one who left.
            $gone = User::whereKey($class->members()->orderBy('id')->pluck('user_id'))->orderBy('nim')->get()->last();
            [$status, $note] = $name === 'TI-2J'
                ? [StudentStatus::OnLeave, 'Cuti Akademik satu semester.']
                : [StudentStatus::Left, 'Mengundurkan diri.'];
            $world->at($world->startOf('running')->subWeeks(3), $coordinator, fn () => $roster->setStatus($gone, $term->id, $status, $coordinator, $note));
        }

        $this->graduatedClass($world, $hash, $roster, $coordinator);
        $this->leaveDuringBlock($world, $leave, $coordinator);
    }

    private function graduatedClass(DemoWorld $world, string $hash, ClassRosterService $roster, User $coordinator): void
    {
        $class = ClassGroup::createOrFirst([
            'study_program_id' => $world->ti->id, 'academic_term_id' => $world->previousTerm->id, 'name' => 'TI-4A',
        ]);

        foreach ($this->students($world, $hash, 5) as $student) {
            $roster->place($student, $class);
            $roster->setStatus($student, $world->previousTerm->id, StudentStatus::Graduated, $coordinator);
        }
    }

    /** A member of a running team of five goes on leave; the team carries on with four. */
    private function leaveDuringBlock(DemoWorld $world, StudentLeaveService $leave, User $coordinator): void
    {
        $team = Team::where('pbl_block_id', $world->blocks['running']->id)
            ->where('name', 'like', '% TI-3H')
            ->withCount('members')
            ->orderBy('name')
            ->get()
            ->firstWhere('members_count', 5);
        $student = $team->users()->orderByDesc('nim')->first();

        $world->at($world->now->copy()->subWeek(), $coordinator, fn () => $leave->setStatus(
            $student, $world->ti->id, $world->currentTerm->id, StudentStatus::OnLeave, $coordinator, 'Cuti Akademik mulai minggu ke-9.',
        ));
    }

    /** @return list<User> */
    private function students(DemoWorld $world, string $hash, int $count): array
    {
        $students = [];

        for ($i = 0; $i < $count; $i++, $this->student++) {
            $students[] = IdentityDemoSeeder::account($world, $hash, 'student'.$this->student, 'student', [
                'name' => IdentityDemoSeeder::studentName($this->student),
                'nim' => DemoWorld::nim($this->student),
                'auth_provider' => AuthProvider::Siakad,
                'study_program_id' => $world->ti->id,
            ]);
            // Later seeders notify every account of the world; these need none.
            unset($world->users['student'.$this->student]);
        }

        return $students;
    }
}

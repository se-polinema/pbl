<?php

namespace Database\Seeders\Demo;

use App\Enums\AuthProvider;
use App\Enums\DemoCondition;
use App\Enums\TaskColumn;
use App\Enums\TaskPriority;
use App\Models\PblBlock;
use App\Models\User;
use App\Services\PblBlockService;
use App\Services\TaskService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * The students for the situations of DemoCondition that no member of the block
 * cohorts is in. They come after the cohorts, so those stay as they are.
 */
class ConditionDemoSeeder extends Seeder
{
    use GuardsEnvironment;

    public static function lastStudent(): int
    {
        return max(array_map(fn (DemoCondition $condition) => $condition->student(), DemoCondition::cases()));
    }

    public function run(DemoWorld $world, PblBlockService $blocks, TaskService $tasks): void
    {
        $this->guardEnvironment();

        $hash = Hash::make($world->password);

        // No application path creates an account without a name; the SIAKAD sign-in fills one in.
        $unsigned = [
            DemoCondition::NeverSignedIn->student() => false,
            DemoCondition::NameEmpty->student()     => true,
        ];

        for ($number = DemoWorld::STUDENTS + 1; $number <= self::lastStudent(); $number++) {
            $student = IdentityDemoSeeder::account($world, $hash, 'student'.$number, 'student', [
                'name'          => ($unsigned[$number] ?? false) ? '' : IdentityDemoSeeder::studentName($number),
                'nim'           => DemoWorld::nim($number),
                'auth_provider' => AuthProvider::Siakad,
            ]);

            // A notification that was read would mean they had signed in.
            if (isset($unsigned[$number])) {
                unset($world->users['student'.$number]);
                $this->enroll($blocks, $world->blocks['new'], $student, 'TI-3I');
            }
        }

        $student = fn (DemoCondition $condition) => $world->student($condition->student());

        $this->enroll($blocks, $world->blocks['finished'], $student(DemoCondition::FinishedAndRunningBlock), 'TI-3B');
        $this->enroll($blocks, $world->blocks['running'], $student(DemoCondition::FinishedAndRunningBlock), 'TI-3A');
        $this->enroll($blocks, $world->blocks['setup'], $student(DemoCondition::BlockSetup), 'SIB-3B');
        // A regular class in the international block, so the open teams there refuse them.
        $this->enroll($blocks, $world->blocks['new'], $student(DemoCondition::OtherClass), 'TI-3H');

        // Accounts are deactivated by soft deletion; no screen does that to a student yet.
        activity()->withoutLogging(fn () => $student(DemoCondition::Deactivated)->delete());
        unset($world->users['student'.DemoCondition::Deactivated->student()]);

        $this->taskInReview($world, $tasks);
    }

    private function enroll(PblBlockService $blocks, PblBlock $block, User $student, string $class): void
    {
        $blocks->enrollStudents($block, [$student->id], $blocks->classNamed($block, $class));
    }

    /** Gives one member of the leading team a task in every column. */
    private function taskInReview(DemoWorld $world, TaskService $tasks): void
    {
        $assignee = $world->student(DemoCondition::TasksEveryColumn->student());

        $world->at($world->now->copy()->subDays(2), $assignee, fn () => $tasks->create(
            $world->teams['running'][0],
            $world->blocks['running']->milestones()->get()[2],
            [
                'title'          => 'Tinjau rancangan API',
                'column'         => TaskColumn::Review,
                'priority'       => TaskPriority::Medium,
                'assigned_to_id' => $assignee->id,
                'due_date'       => $world->now->copy()->addDays(2)->toDateString(),
            ],
        ));
    }
}

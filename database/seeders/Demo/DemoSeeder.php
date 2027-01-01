<?php

namespace Database\Seeders\Demo;

use App\Contracts\GitProvider;
use App\Contracts\OriginalityProvider;
use App\Models\User;
use App\Services\Git\FakeGitProvider;
use App\Services\Originality\FakeOriginalityProvider;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    use GuardsEnvironment;

    public function run(): void
    {
        $this->guardEnvironment();

        if (User::withTrashed()->where('email', DemoWorld::email('admin'))->exists()) {
            $this->command?->warn('Demo data is already present. Run migrate:fresh --seed to rebuild it.');

            return;
        }

        $world = new DemoWorld(Carbon::now());
        app()->instance(DemoWorld::class, $world);
        app()->instance(GitProvider::class, $world->git = new FakeGitProvider);
        app()->instance(OriginalityProvider::class, new FakeOriginalityProvider);
        fake()->seed(20260101);

        $previousTestNow = Carbon::getTestNow();

        try {
            DB::transaction(fn () => $this->call([
                IdentityDemoSeeder::class,
                AcademicDemoSeeder::class,
                CurriculumDemoSeeder::class,
                PblCycleDemoSeeder::class,
                TeamsDemoSeeder::class,
                WorkspaceDemoSeeder::class,
                LogbookDemoSeeder::class,
                SubmissionsDemoSeeder::class,
                AssessmentDemoSeeder::class,
                // Before reporting, which gives every account in the world its notifications.
                ConditionDemoSeeder::class,
                ClassDemoSeeder::class,
                // Once every class exists.
                LecturerClassDemoSeeder::class,
                RosterDemoSeeder::class,
                ReportingDemoSeeder::class,
                ShowcaseDemoSeeder::class,
            ]));
        } finally {
            Carbon::setTestNow($previousTestNow);
            Auth::forgetUser();
            app()->forgetInstance(GitProvider::class);
            app()->forgetInstance(OriginalityProvider::class);
            app()->forgetInstance(DemoWorld::class);
        }

        $this->printAccounts($world);
    }

    private function printAccounts(DemoWorld $world): void
    {
        $this->command?->table(['Account', 'Role'], [
            ...array_map(
                fn (string $key) => [DemoWorld::email($key), $world->user($key)->getRoleNames()->implode(', ')],
                ['admin', 'kajur', 'kaprodi', 'coordinator', 'kaprodi.sib', 'coordinator.sib', 'lecturer1', 'lecturer2', 'lecturer3', 'lecturer4', 'lecturer5'],
            ),
            [DemoWorld::email('student1').' … '.DemoWorld::email('student'.ConditionDemoSeeder::lastStudent()), 'student'],
        ]);
        $this->command?->info('Password for all demo accounts: '.$world->password);
        if (config('demo.bulk')) {
            $this->command?->info('Bulk classes: student101 onwards (set DEMO_BULK=false to leave them out).');
        }
        $this->command?->info('README.md lists which student to use for which situation.');
        $this->command?->info('Students sign in through SIAKAD (SIAKAD_DRIVER=demo, NIM '.DemoWorld::nim(1).' …). '
            .'Staff use /login/partner after setting DEMO_STAFF_LOGIN=true; the admin can always use it.');
    }
}

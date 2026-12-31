<?php

namespace App\Services;

use App\Enums\DemoCondition;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\Siakad\DemoSiakadClient;
use App\Support\SiakadLogin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The one-click account chooser of the simulated SIAKAD, for `local` and
 * `testing` with SIAKAD_DRIVER=demo only. It offers seeded demo students and
 * nobody else, so an imported real account is never a click away.
 */
class DemoSiakadSignIn
{
    public function enabled(): bool
    {
        return app()->environment(['local', 'testing'])
            && config('services.siakad.driver') === 'demo'
            && SiakadLogin::enabled();
    }

    /**
     * Those with a named condition come first.
     *
     * @return Collection<int, array{nim: string, name: string, classes: list<string>, conditions: list<string>}>
     */
    public function students(): Collection
    {
        $users = $this->demoStudents()->orderBy('nim')->get();

        $classes = Enrollment::with('classGroup')
            ->whereIn('user_id', $users->modelKeys())
            ->orderBy('id')
            ->get()
            ->groupBy('user_id');

        return $users->map(fn (User $user) => [
            'nim'        => $user->nim,
            'name'       => (string) $user->name,
            'classes'    => $classes->get($user->id, collect())->pluck('classGroup.name')->unique()->values()->all(),
            'conditions' => array_map(
                fn (DemoCondition $condition) => $condition->label(),
                DemoCondition::ofStudent(DemoSiakadClient::number($user->nim)),
            ),
        ])->sortBy(fn (array $student) => [$student['conditions'] === [], $student['nim']])->values();
    }

    /** What the simulated SIAKAD says about a demo student, or null for anybody else. */
    public function profile(string $nim): ?array
    {
        $user = $this->demoStudents()->where('nim', $nim)->first();

        return $user ? DemoSiakadClient::profile($user) : null;
    }

    /** Deactivated accounts included: SIAKAD knows them, this application refuses them. */
    private function demoStudents(): Builder
    {
        return User::withTrashed()
            ->role('student')
            ->where('nim', 'like', DemoSiakadClient::NIM_PREFIX.'%')
            ->where('email', 'like', '%@'.User::DEMO_DOMAIN);
    }
}

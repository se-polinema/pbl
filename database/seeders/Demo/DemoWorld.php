<?php

namespace Database\Seeders\Demo;

use App\Models\AcademicTerm;
use App\Models\Department;
use App\Models\PblBlock;
use App\Models\ScheduleTemplate;
use App\Models\StudyProgram;
use App\Models\Team;
use App\Models\User;
use App\Services\Git\FakeGitProvider;
use App\Services\Siakad\DemoSiakadClient;
use Carbon\Carbon;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** What earlier demo seeders created, under the names later ones look it up by. */
class DemoWorld
{
    public const DOMAIN = User::DEMO_DOMAIN;

    public const STUDENTS = 62;

    /** Numbers of the students of each block (student{n}@demo.test). */
    public const COHORTS = [
        'running'  => [1, 20],
        'finished' => [21, 36],
        'new'      => [37, 56],
        'minimal'  => [57, 62],
    ];

    public readonly Carbon $now;

    public readonly string $password;

    public FakeGitProvider $git;

    /** @var array<string, User> */
    public array $users = [];

    public Department $department;

    public StudyProgram $ti;

    public StudyProgram $sib;

    public AcademicTerm $previousTerm;

    public AcademicTerm $currentTerm;

    public ScheduleTemplate $template;

    /** @var array<string, list<\App\Models\Course>> keyed by program code */
    public array $courses = [];

    /** @var array<string, PblBlock> finished, running, new, minimal, setup */
    public array $blocks = [];

    /** @var array<string, list<Team>> keyed like $blocks */
    public array $teams = [];

    public function __construct(Carbon $now)
    {
        $this->now      = $now->copy();
        $this->password = config('demo.password') ?: Str::password(16, symbols: false);
    }

    public static function email(string $key): string
    {
        return $key.'@'.self::DOMAIN;
    }

    public static function nim(int $number): string
    {
        return DemoSiakadClient::NIM_PREFIX.str_pad((string) $number, 8, '0', STR_PAD_LEFT);
    }

    public function user(string $key): User
    {
        return $this->users[$key];
    }

    public function student(int $number): User
    {
        return $this->users['student'.$number];
    }

    /** @return list<User> */
    public function cohort(string $block): array
    {
        return array_map($this->student(...), range(...self::COHORTS[$block]));
    }

    public function strongStudent(): User
    {
        return $this->student(1);
    }

    public function weakStudent(): User
    {
        return $this->student(5);
    }

    /** Lecturer of the nth course of a block; the SIB blocks have a single lecturer. */
    public function lecturerFor(string $block, int $course = 0): User
    {
        return in_array($block, ['minimal', 'setup'], true)
            ? $this->user('lecturer5')
            : $this->user('lecturer'.($course + 1));
    }

    /** Monday of week 1 of a block. The running block is in week 10 today. */
    public function startOf(string $block): Carbon
    {
        $current = $this->now->copy()->startOfWeek()->subWeeks(9);

        return $block === 'finished' ? $current->subWeeks(26) : $current;
    }

    /** Runs $callback as if it were $when (never later than now), signed in as $actor. */
    public function at(Carbon $when, ?User $actor, Closure $callback): mixed
    {
        Carbon::setTestNow($when->min($this->now)->copy());
        $actor ? Auth::setUser($actor) : Auth::forgetUser();

        try {
            return $callback();
        } finally {
            Carbon::setTestNow($this->now);
        }
    }
}

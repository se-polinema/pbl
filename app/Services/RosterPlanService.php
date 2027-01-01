<?php

namespace App\Services;

use App\Enums\StudentStatus;
use App\Imports\StudentsImport;
use App\Models\AcademicTerm;
use App\Models\ClassGroup;
use App\Models\ClassMember;
use App\Models\StudentTermStatus;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** What an uploaded class list changes in a term, and the change itself (PRD-17). */
class RosterPlanService
{
    public function __construct(
        private readonly ClassRosterService $roster,
        private readonly StudentLeaveService $leave,
    ) {}

    /**
     * Compares the rows with the program's lists of the term. Reads only.
     *
     * @param  list<array{nim: string, name: ?string, class: ?string, status: ?string}>  $rows
     * @return array{new: list<array>, moves: list<array>, statuses: list<array>, missing: list<array>, refused: list<array>, unchanged: int}
     */
    public function plan(array $rows, StudyProgram $program, AcademicTerm $term): array
    {
        $plan = ['new' => [], 'moves' => [], 'statuses' => [], 'missing' => [], 'refused' => [], 'unchanged' => 0];
        $nims = array_column($rows, 'nim');
        $accounts = User::withTrashed()->with('roles')->whereIn('nim', $nims)->get()->keyBy('nim');
        $members = ClassMember::with('classGroup:id,name,study_program_id')->where('academic_term_id', $term->id)->get()->keyBy('user_id');
        $statuses = StudentTermStatus::where('academic_term_id', $term->id)->get()->keyBy('user_id');
        $previous = $this->previousMembers($program, $term);
        $inTeam = $this->roster->inUnfinishedTeams($accounts->pluck('id')->all(), $term->id, $program->id);

        foreach ($rows as $row) {
            $account = $accounts->get($row['nim']);
            $class = ClassGroup::normalizeName((string) ($row['class'] ?? ''));
            $status = StudentStatus::tryFrom((string) ($row['status'] ?? ''));
            // Going on leave or leaving takes them out of their team, which frees the class.
            $leaves = in_array($status, [StudentStatus::OnLeave, StudentStatus::Left], true);
            $person = ['nim' => $row['nim'], 'name' => $account?->name ?: ($row['name'] ?? '') ?: '(no name yet)'];

            if ($account === null) {
                if (($row['name'] ?? '') === '') {
                    $plan['refused'][] = $person + ['reason' => 'A new student needs a name.'];

                    continue;
                }

                $plan['new'][] = $person + ['to' => $class, 'status' => $status?->value ?? StudentStatus::Active->value];

                continue;
            }

            $member = $members->get($account->id);
            $refusal = match (true) {
                $account->trashed() || ! $account->isStudent() => 'This NIM belongs to an account that is not an active student account.',
                $account->study_program_id !== null && $account->study_program_id !== $program->id,
                $member !== null && $member->classGroup->study_program_id !== $program->id => 'A student of another study program.',
                default => null,
            };

            if ($refusal !== null) {
                $plan['refused'][] = $person + ['reason' => $refusal];

                continue;
            }

            $changed = false;
            $current = $statuses->get($account->id)?->status ?? StudentStatus::Active;

            if ($status !== null && $status !== $current) {
                $plan['statuses'][] = $person + ['id' => $account->id, 'from' => $current->value, 'to' => $status->value];
                $changed = true;
            }

            if ($class !== '' && $member !== null && $member->classGroup->name !== $class && isset($inTeam[$account->id]) && ! $leaves) {
                $plan['refused'][] = $person + ['reason' => 'In a team: remove them from it before changing class. Their status change, if any, still applies.'];
            } elseif ($class !== '' && $member?->classGroup->name !== $class) {
                // A new student of the term comes from their class of the term before.
                $from = $member?->classGroup->name ?? $previous->get($account->id)?->classGroup->name;
                $plan['moves'][] = $person + ['id' => $account->id, 'from' => $from, 'to' => $class];
                $changed = true;
            }

            $plan['unchanged'] += $changed ? 0 : 1;
        }

        $listed = $accounts->pluck('id')->flip();
        $plan['missing'] = $members->filter(fn (ClassMember $member) => $member->classGroup->study_program_id === $program->id)
            ->union($previous)
            ->reject(fn (ClassMember $member, string $userId) => $listed->has($userId) || $member->user === null)
            ->sortBy('user.name')
            ->map(fn (ClassMember $member) => [
                'nim' => $member->user->nim,
                'name' => $member->user->name ?: '(no name yet)',
                'class' => $member->classGroup->name,
            ])
            ->values()
            ->all();

        return $plan;
    }

    /**
     * Applies the rows as plan() describes them. Missing students are left as they are.
     *
     * @return array{created: int, moved: int, statuses: int, skipped: list<string>}
     */
    public function apply(array $rows, StudyProgram $program, AcademicTerm $term, User $actor): array
    {
        return DB::transaction(function () use ($rows, $program, $term, $actor) {
            $plan = $this->plan($rows, $program, $term);
            $done = ['created' => 0, 'moved' => 0, 'statuses' => 0, 'skipped' => array_map(
                fn (array $row) => "{$row['nim']}: {$row['reason']}", $plan['refused'])];
            $newNims = array_column($plan['new'], 'nim');

            // The student import makes the accounts, with its checks.
            $import = new StudentsImport;
            $import->collection(collect($plan['new'])->map(fn (array $row) => collect(['nim' => $row['nim'], 'name' => $row['name']])));
            User::whereKey($import->studentIds())->get()->each(fn (User $student) => $student->update(['study_program_id' => $program->id]));
            $done['created'] = $import->importedCount();

            $accounts = User::whereIn('nim', array_column($rows, 'nim'))->get()->keyBy('nim');
            // A row with only its class refused still has its status applied.
            $refused = array_flip(array_diff(array_column($plan['refused'], 'nim'), array_column($plan['statuses'], 'nim')));
            $moving = array_flip(array_merge($newNims, array_column($plan['moves'], 'nim')));
            $changing = array_flip(array_column($plan['statuses'], 'nim'));

            foreach ($rows as $row) {
                $student = $accounts->get($row['nim']);

                if ($student === null || isset($refused[$row['nim']])) {
                    continue;
                }

                $status = StudentStatus::tryFrom((string) ($row['status'] ?? ''));
                $class = ClassGroup::normalizeName((string) ($row['class'] ?? ''));

                // The status first: someone going on leave leaves their team, and can then change class.
                if ($status !== null && (isset($changing[$row['nim']]) || (in_array($row['nim'], $newNims, true) && $status !== StudentStatus::Active))) {
                    $this->leave->setStatus($student, $program->id, $term->id, $status, $actor);
                    $done['statuses']++;
                }

                if ($class !== '' && isset($moving[$row['nim']])) {
                    try {
                        $this->roster->place($student, ClassGroup::createOrFirst([
                            'study_program_id' => $program->id, 'academic_term_id' => $term->id, 'name' => $class,
                        ]));
                        $done['moved']++;
                    } catch (\DomainException $e) {
                        $done['skipped'][] = "{$row['nim']}: {$e->getMessage()}";
                    }
                }
            }

            foreach ($import->rejected() as $rejected) {
                $done['skipped'][] = "{$plan['new'][$rejected['row'] - 2]['nim']}: {$rejected['reason']}";
            }

            return $done;
        });
    }

    /**
     * Who was on a list of the program in the latest earlier term that has any,
     * and was active in it.
     *
     * @return Collection<string, ClassMember> by user id
     */
    private function previousMembers(StudyProgram $program, AcademicTerm $term): Collection
    {
        $earlier = ClassMember::query()
            ->join('class_groups', 'class_groups.id', '=', 'class_members.class_group_id')
            ->join('academic_terms', 'academic_terms.id', '=', 'class_members.academic_term_id')
            ->where('class_groups.study_program_id', $program->id)
            ->where('academic_terms.start_date', '<', $term->start_date)
            ->orderByDesc('academic_terms.start_date')
            ->value('class_members.academic_term_id');

        if ($earlier === null) {
            return collect();
        }

        $gone = StudentTermStatus::where('academic_term_id', $earlier)
            ->whereIn('status', [StudentStatus::Left, StudentStatus::Graduated])
            ->pluck('user_id');

        return ClassMember::with(['classGroup:id,name,study_program_id', 'user:id,name,nim'])
            ->where('academic_term_id', $earlier)
            ->whereHas('classGroup', fn ($class) => $class->where('study_program_id', $program->id))
            ->whereNotIn('user_id', $gone)
            ->get()
            ->keyBy('user_id');
    }
}

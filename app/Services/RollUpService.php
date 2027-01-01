<?php

namespace App\Services;

use App\Enums\DegreeLevel;
use App\Enums\StudentStatus;
use App\Models\AcademicTerm;
use App\Models\ClassGroup;
use App\Models\ClassMember;
use App\Models\StudentTermStatus;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Moves the classes of an earlier term up a level into a new one (PRD-17). */
class RollUpService
{
    public function __construct(private readonly ClassRosterService $roster) {}

    /**
     * What rolling up these classes would do. Reads only.
     *
     * @param  Collection<int, ClassGroup>  $classes  of one earlier term and one program
     * @return list<array>
     */
    public function preview(Collection $classes, AcademicTerm $to): array
    {
        if ($classes->isEmpty()) {
            return [];
        }

        $final = $this->finalLevel($classes->first()->studyProgram);
        $members = ClassMember::with('user:id,name,nim')->whereIn('class_group_id', $classes->modelKeys())->get()
            ->filter(fn (ClassMember $member) => $member->user !== null);
        $users = $members->pluck('user_id');
        $statuses = fn (string $termId) => StudentTermStatus::where('academic_term_id', $termId)
            ->whereIn('user_id', $users)
            ->where('status', '!=', StudentStatus::Active)
            ->get()
            ->keyBy('user_id');
        $before = $statuses($classes->first()->academic_term_id);
        $after = $statuses($to->id);
        $taken = ClassMember::with('classGroup:id,name')->where('academic_term_id', $to->id)->whereIn('user_id', $users)->get()->keyBy('user_id');
        $existing = ClassGroup::where('study_program_id', $classes->first()->study_program_id)
            ->where('academic_term_id', $to->id)
            ->pluck('name')
            ->flip();

        return $classes->sortBy('name')->values()->map(function (ClassGroup $class) use ($members, $before, $after, $taken, $existing, $final) {
            $graduates = $class->level !== null && $class->level >= $final;
            $name = $graduates ? null : $this->nextName($class);
            $carried = [];
            $left = [];

            foreach ($members->where('class_group_id', $class->id)->sortBy('user.name') as $member) {
                $person = ['id' => $member->user_id, 'name' => $member->user->name, 'nim' => $member->user->nim];
                $status = $before->get($member->user_id)?->status ?? ($graduates ? null : $after->get($member->user_id)?->status);
                $reason = $status?->label()
                    ?? (! $graduates && $taken->has($member->user_id) ? 'Already in '.$taken[$member->user_id]->classGroup->name : null);

                $reason === null ? $carried[] = $person : $left[] = $person + ['reason' => $reason];
            }

            return [
                'id' => $class->id,
                'from' => $class->name,
                'name' => $name,
                'level' => $graduates || $class->level === null ? null : $class->level + 1,
                'graduates' => $graduates,
                'exists' => $name !== null && $existing->has($name),
                'carried' => $carried,
                'left' => $left,
            ];
        })->all();
    }

    /**
     * @param  Collection<int, ClassGroup>  $classes
     * @param  array<string, ?string>  $names  the name of the new class, by the id of the old one
     * @return array{carried: int, graduated: int}
     */
    public function apply(Collection $classes, AcademicTerm $to, array $names, User $actor): array
    {
        return DB::transaction(function () use ($classes, $to, $names, $actor) {
            $done = ['carried' => 0, 'graduated' => 0];

            foreach ($this->preview($classes, $to) as $plan) {
                $source = $classes->firstWhere('id', $plan['id']);
                $students = User::whereKey(array_column($plan['carried'], 'id'))->get();

                if ($plan['graduates']) {
                    // Their last term is the one they finished in.
                    $students->each(fn (User $student) => $this->roster->setStatus($student, $source->academic_term_id, StudentStatus::Graduated, $actor));
                    $done['graduated'] += $students->count();

                    continue;
                }

                $name = ClassGroup::normalizeName((string) ($names[$source->id] ?? $plan['name']));

                if ($name === '') {
                    throw new \DomainException("Give the class that follows {$source->name} a name.");
                }

                $class = ClassGroup::createOrFirst(
                    ['study_program_id' => $source->study_program_id, 'academic_term_id' => $to->id, 'name' => $name],
                    ['level' => $plan['level'] ?? ClassGroup::levelFromName($name)],
                );

                // A student in two of the chosen classes goes with the first.
                foreach ($students as $student) {
                    if (! ClassMember::where('user_id', $student->id)->where('academic_term_id', $to->id)->exists()) {
                        $this->roster->place($student, $class);
                        $done['carried']++;
                    }
                }
            }

            return $done;
        });
    }

    /** "TI-2A" becomes "TI-3A"; null when the name does not carry the level. */
    private function nextName(ClassGroup $class): ?string
    {
        if ($class->level === null || ClassGroup::levelFromName($class->name) !== $class->level) {
            return null;
        }

        // The same places levelFromName() looks, in the same order.
        foreach (['/(?<![A-Z0-9])'.$class->level.'(?![0-9])/', '/(?<![0-9])'.$class->level.'(?![0-9])/'] as $pattern) {
            if (preg_match($pattern, $class->name)) {
                return preg_replace($pattern, (string) ($class->level + 1), $class->name, 1);
            }
        }

        return null;
    }

    /** A D3 program ends at level 3, the others at level 4. */
    private function finalLevel(StudyProgram $program): int
    {
        return $program->level === DegreeLevel::D3 ? 3 : max(ClassGroup::LEVELS);
    }
}

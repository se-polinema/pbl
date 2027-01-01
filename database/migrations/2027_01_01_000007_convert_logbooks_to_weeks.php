<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * LOG-37: every existing row becomes a weekly logbook with one activity. Rows of
 * one student and week are merged; those merged away are soft deleted and keep
 * their old values. It stops, changing nothing, if a student's hours differ.
 */
return new class extends Migration
{
    /** The most advanced state of the merged rows wins, an open rejection above all. */
    private const ORDER = ['rejected' => 4, 'submitted' => 3, 'verified' => 2, 'draft' => 1];

    private array $rows = [];

    /** @var array<string, string> evidence id => activity id */
    private array $links = [];

    public function up(): void
    {
        DB::transaction(function () {
            $before = $this->hours(DB::table('logbooks')->whereNull('deleted_at')->whereNull('week_start'), 'hours');

            $this->convert();

            $after = $this->hours(
                DB::table('logbook_activities')->join('logbooks', 'logbooks.id', '=', 'logbook_activities.logbook_id'),
                'logbook_activities.hours',
            );

            foreach ($before as $user => $hours) {
                if (abs($hours - ($after[$user] ?? 0)) > 0.001) {
                    throw new RuntimeException("Logbook hours of user {$user} changed from {$hours} to ".($after[$user] ?? 0).'.');
                }
            }
        });
    }

    /** The old columns were left as they were, so there is nothing to restore. */
    public function down(): void {}

    private function hours($query, string $column): array
    {
        return $query->selectRaw("logbooks.user_id, sum({$column}) as total")->groupBy('logbooks.user_id')
            ->get()->mapWithKeys(fn ($row) => [$row->user_id => (float) $row->total])->all();
    }

    private function convert(): void
    {
        $blocks = DB::table('teams')
            ->join('pbl_blocks', 'pbl_blocks.id', '=', 'teams.pbl_block_id')
            ->join('academic_terms', 'academic_terms.id', '=', 'pbl_blocks.academic_term_id')
            ->get(['teams.id', 'teams.pbl_block_id', 'teams.class_group_id', 'pbl_blocks.coordinator_id', 'academic_terms.start_date'])
            ->keyBy('id');
        $milestones = DB::table('milestones')->orderBy('due_date')->get(['id', 'pbl_block_id', 'due_date'])->groupBy('pbl_block_id');
        $reviewers = $this->reviewers($blocks);
        $evidences = DB::table('logbook_evidences')->get()->groupBy('logbook_id');

        $weeks = DB::table('logbooks')->whereNull('deleted_at')->whereNull('week_start')->orderBy('created_at')->orderBy('id')->get()
            ->groupBy(function ($row) use ($blocks) {
                $start = CarbonImmutable::parse($blocks[$row->team_id]->start_date)->startOfWeek();

                return "{$row->team_id}|{$row->user_id}|".$start->addWeeks(max(1, (int) $row->week) - 1)->toDateString();
            });

        foreach ($weeks as $key => $rows) {
            [$teamId, , $weekStart] = explode('|', $key);
            $team = $blocks[$teamId];

            $this->week(
                $rows,
                CarbonImmutable::parse($weekStart),
                CarbonImmutable::parse($team->start_date),
                $milestones->get($team->pbl_block_id, collect()),
                $reviewers[$teamId] ?? [],
                $evidences,
            );
        }

        foreach ($this->rows as $table => $inserts) {
            foreach (array_chunk($inserts, 200) as $chunk) {
                DB::table($table)->insert($chunk);
            }
        }

        foreach ($this->links as $evidence => $activity) {
            DB::table('logbook_evidences')->where('id', $evidence)->update(['logbook_activity_id' => $activity]);
        }
    }

    private function week(Collection $rows, CarbonImmutable $weekStart, CarbonImmutable $termStart, Collection $milestones, array $reviewers, Collection $evidences): void
    {
        // Rows come oldest first; the newest of the most advanced state is kept.
        $primary = $rows->reverse()->sortByDesc(fn ($row) => self::ORDER[$row->status])->first();
        $status = $primary->status === 'rejected' ? 'needs_revision' : $primary->status;
        $milestone = $milestones->first(fn ($m) => CarbonImmutable::parse($m->due_date)->gte($weekStart)) ?? $milestones->last();
        $activities = [];

        foreach ($rows as $row) {
            $written = CarbonImmutable::parse($row->created_at ?? $weekStart)->startOfDay();
            // The old rows have no date: the day they were written, if that is a day of the week.
            $date = $written->between($weekStart, $weekStart->addDays(4)) ? $written : $weekStart->addDays(4);
            $date = $date->max($termStart);
            $activity = $this->row('logbook_activities', [
                'logbook_id' => $primary->id, 'activity_date' => $date->toDateString(),
                'description' => $row->activity, 'hours' => $row->hours,
            ], $row->created_at, $row->updated_at);
            $attached = $evidences->get($row->id, collect());

            DB::table('logbook_evidences')->where('logbook_id', $row->id)
                ->update(['logbook_id' => $primary->id]);
            // The activities are inserted in chunks later, so the link is set after them.
            foreach ($attached as $evidence) {
                $this->links[$evidence->id] = $activity;
            }

            $activities[] = [
                'id' => $activity, 'date' => $date->toDateString(), 'description' => $row->activity,
                'hours' => (float) $row->hours, 'task_id' => null, 'is_late' => false,
                'evidences' => $attached->map(fn ($e) => [
                    'id' => $e->id, 'type' => $e->type, 'ref' => $e->ref ?? $e->commit_hash,
                ])->values()->all(),
            ];
        }

        $submittedAt = $status === 'draft' ? null : ($rows->max('submitted_at') ?? $primary->created_at);
        $verifiedByOne = $status === 'verified';

        DB::table('logbooks')->whereIn('id', $rows->pluck('id')->reject(fn ($id) => $id === $primary->id)->all())
            ->update(['deleted_at' => now()]);
        DB::table('logbooks')->where('id', $primary->id)->update([
            'week_start' => $weekStart->toDateString(),
            'milestone_id' => $milestone->id ?? $primary->milestone_id,
            'status' => $status,
            'submitted_at' => $submittedAt,
            'verified_by_one' => $verifiedByOne,
        ]);

        if ($submittedAt === null) {
            return;
        }

        $this->row('logbook_submissions', [
            'logbook_id' => $primary->id, 'version' => 1, 'submitted_at' => $submittedAt,
            'snapshot' => json_encode(['activities' => $activities, 'marks' => []]),
        ], $submittedAt, $submittedAt);

        $this->decisions($rows, $primary->id, $status, $submittedAt, $reviewers);
    }

    private function decisions(Collection $rows, string $logbookId, string $status, string $submittedAt, array $reviewers): void
    {
        $expected = [];

        // Nobody is back-dated as missed: a week still waiting gets a week from now.
        if ($status === 'submitted') {
            foreach ($reviewers as $lecturer) {
                $expected[$lecturer] = ['due_at' => now()->addDays(7), 'state' => 'pending', 'reviewed_at' => null];
            }
        }

        foreach ($rows as $row) {
            if (! in_array($row->status, ['verified', 'rejected'], true) || $row->verified_by_id === null) {
                continue;
            }

            $at = $row->verified_at ?? $row->updated_at ?? now();
            $this->row('logbook_reviews', [
                'logbook_id' => $logbookId, 'reviewer_id' => $row->verified_by_id, 'version' => 1,
                'decision' => $row->status === 'verified' ? 'approve' : 'request_revision',
                'comment' => $row->rejection_reason,
            ], $at, $at);

            $due = CarbonImmutable::parse($submittedAt)->addDays(7);
            $expected[$row->verified_by_id] = [
                'due_at' => $due,
                'state' => CarbonImmutable::parse($at)->lte($due) ? 'reviewed_on_time' : 'reviewed_late',
                'reviewed_at' => $at,
            ];
        }

        foreach ($expected as $lecturer => $values) {
            $this->row('logbook_review_expectations', ['logbook_id' => $logbookId, 'lecturer_id' => $lecturer] + $values, $submittedAt, $submittedAt);
        }
    }

    /**
     * The lecturers who review each team: those whose assignment covers its
     * class, and the block's coordinator lecturer.
     *
     * @return array<string, list<string>>
     */
    private function reviewers(Collection $teams): array
    {
        $assignments = DB::table('block_lecturers')->get(['id', 'pbl_block_id', 'user_id', 'is_coordinator'])->groupBy('pbl_block_id');
        $classes = DB::table('block_lecturer_class_groups')->get()->groupBy('block_lecturer_id');
        $active = DB::table('users')->whereNull('deleted_at')->pluck('id')->flip();

        return $teams->map(function ($team) use ($assignments, $classes, $active) {
            return $assignments->get($team->pbl_block_id, collect())
                ->filter(fn ($assignment) => $assignment->is_coordinator
                    || $team->class_group_id === null
                    || ! $classes->has($assignment->id)
                    || $classes[$assignment->id]->contains('class_group_id', $team->class_group_id))
                ->pluck('user_id')
                ->push($team->coordinator_id)
                ->filter(fn ($id) => $id !== null && $active->has($id))
                ->unique()->values()->all();
        })->all();
    }

    private function row(string $table, array $values, mixed $createdAt, mixed $updatedAt): string
    {
        $id = (string) Str::uuid7();
        $this->rows[$table][] = ['id' => $id] + $values + ['created_at' => $createdAt, 'updated_at' => $updatedAt];

        return $id;
    }
};

<?php

namespace App\Services;

use App\Enums\LogbookStatus;
use App\Enums\NoActivityReason;
use App\Models\Logbook;
use App\Models\LogbookActivity;
use App\Models\LogbookDayMark;
use App\Support\BlockCalendar;
use Carbon\CarbonImmutable;

/**
 * The figures of a team's logbooks, without their text: the week strip (LOG-20)
 * and the hours, late hours, missing weeks and marked days per student (LOG-13,
 * LOG-18). Three queries, whatever the number of students.
 */
class LogbookStats
{
    /** The hours of these weeks count in the contribution factor (LOG-34). */
    public const COUNTED = [LogbookStatus::Submitted, LogbookStatus::Verified];

    /**
     * @param  iterable<string>  $userIds
     * @return array<string, array{weeks: list<array>, hours: float, onTimeHours: float, lateHours: float, weeksSubmitted: int, weeksMissing: int, marks: array<string, int>}>
     */
    public function ofTeam(string $teamId, iterable $userIds, BlockCalendar $calendar): array
    {
        $userIds = collect($userIds)->values();
        $logbooks = Logbook::where('team_id', $teamId)->whereIn('user_id', $userIds)->whereNotNull('week_start')->get();
        $activities = LogbookActivity::whereIn('logbook_id', $logbooks->modelKeys())->toBase()
            ->get(['logbook_id', 'hours', 'is_late'])->groupBy('logbook_id');
        $marks = LogbookDayMark::whereIn('logbook_id', $logbooks->modelKeys())->toBase()
            ->get(['logbook_id', 'reason', 'is_late'])->groupBy('logbook_id');
        $byUser = $logbooks->groupBy('user_id');
        $today = CarbonImmutable::today();

        return $userIds->mapWithKeys(function (string $userId) use ($byUser, $activities, $marks, $calendar, $today) {
            $ofWeek = $byUser->get($userId, collect())->keyBy(fn (Logbook $l) => $l->week_start->toDateString());
            $totals = [
                'hours' => 0.0, 'onTimeHours' => 0.0, 'lateHours' => 0.0, 'weeksSubmitted' => 0, 'weeksMissing' => 0,
                'marks' => array_fill_keys(array_map(fn ($reason) => $reason->value, NoActivityReason::cases()), 0),
            ];
            $weeks = [];

            foreach ($calendar->weeks() as $position => $start) {
                $logbook = $ofWeek->get($start->toDateString());
                $entries = $logbook ? $activities->get($logbook->id, collect()) : collect();
                $marked = $logbook ? $marks->get($logbook->id, collect()) : collect();
                $required = $calendar->isRequired($start);
                $hours = round((float) $entries->sum('hours'), 1);
                $lateHours = round((float) $entries->where('is_late', true)->sum('hours'), 1);

                foreach ($marked->countBy('reason') as $reason => $count) {
                    $totals['marks'][$reason] += $count;
                }
                if ($logbook && in_array($logbook->status, self::COUNTED, true)) {
                    $totals['hours'] += $hours;
                    $totals['lateHours'] += $lateHours;
                    $totals['onTimeHours'] += $hours - $lateHours;
                }
                if ($logbook?->submitted_at) {
                    $totals['weeksSubmitted']++;
                } elseif ($required && $today->gt($calendar->dueAt($start))) {
                    $totals['weeksMissing']++;
                }

                $weeks[] = [
                    'start' => $start->toDateString(),
                    'number' => $position + 1,
                    'status' => match (true) {
                        $logbook?->submitted_at !== null => $logbook->status->value,
                        $entries->isNotEmpty() || $marked->isNotEmpty() => LogbookStatus::Draft->value,
                        ! $required => 'no_activity',
                        default => 'empty',
                    },
                    'late' => $logbook !== null && ($logbook->is_late || $entries->contains('is_late', true) || $marked->contains('is_late', true)),
                    'hours' => $hours,
                    'marks' => $marked->countBy('reason')->all(),
                    'reopened' => $logbook?->reopened_at !== null,
                    'logbookId' => $logbook?->id,
                ];
            }

            return [$userId => ['weeks' => $weeks] + $totals];
        })->all();
    }

    /** What a teammate may see of a week: its status and the late mark (LOG-21, D49). */
    public static function statusOnly(array $weeks): array
    {
        return array_map(fn (array $week) => [
            'start' => $week['start'],
            'number' => $week['number'],
            'status' => $week['status'] === LogbookStatus::Draft->value ? 'empty' : $week['status'],
            'late' => $week['late'] && ! in_array($week['status'], ['draft', 'empty'], true),
        ], $weeks);
    }
}

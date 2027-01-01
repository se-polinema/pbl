<?php

namespace App\Support;

use App\Models\PblBlock;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * The weeks of a block (PRD-14, LOG-2, LOG-19): Monday to Sunday, week 1 the one
 * holding the term's start date, as many as the schedule has. It answers which
 * week a date is in, which days need accounting and when a week is due.
 */
final class BlockCalendar
{
    /** Platform defaults (D50); a coordinator may change them per block. */
    public const DEFAULTS = [
        'late_after_days' => 2,
        'daily_cap' => 12,
        // Days after the week's Sunday: 1 is the following Monday.
        'due_days' => 1,
        'stale_revision_days' => 7,
    ];

    /**
     * @param  Collection<int, array{from: string, to: string, label: string}>  $exceptions
     * @param  Collection<int, object{id: string, due_date: mixed}>  $milestones  by due date
     * @param  array<string, int>  $settings
     */
    public function __construct(
        public readonly CarbonImmutable $start,
        public readonly int $totalWeeks,
        private readonly Collection $exceptions,
        private readonly Collection $milestones,
        private readonly array $settings = [],
    ) {}

    public static function for(PblBlock $block): self
    {
        $block->loadMissing(['academicTerm', 'scheduleTemplate']);

        return new self(
            CarbonImmutable::parse($block->academicTerm->start_date->toDateString()),
            (int) $block->scheduleTemplate->total_weeks,
            $block->calendarExceptions()->orderBy('date_from')->get()->map(fn ($e) => [
                'from' => $e->date_from->toDateString(), 'to' => $e->date_to->toDateString(), 'label' => $e->label,
            ]),
            $block->milestones()->reorder('due_date')->get(['id', 'label', 'due_date']),
            $block->logbook_settings ?? [],
        );
    }

    public function setting(string $key): int
    {
        return (int) ($this->settings[$key] ?? self::DEFAULTS[$key]);
    }

    /** The Monday of the week of a date. */
    public static function monday(CarbonInterface|string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date instanceof CarbonInterface ? $date->toDateString() : $date)->startOfWeek(CarbonInterface::MONDAY);
    }

    public function firstWeek(): CarbonImmutable
    {
        return self::monday($this->start);
    }

    public function end(): CarbonImmutable
    {
        return $this->firstWeek()->addWeeks($this->totalWeeks)->subDay();
    }

    /** Whether the date lies inside the block's dates (LOG-6). */
    public function contains(CarbonInterface|string $date): bool
    {
        $date = CarbonImmutable::parse($date instanceof CarbonInterface ? $date->toDateString() : $date);

        return $date->betweenIncluded($this->start, $this->end());
    }

    /** @return list<CarbonImmutable> the Monday of every week */
    public function weeks(): array
    {
        return array_map(fn (int $i) => $this->firstWeek()->addWeeks($i), range(0, max(0, $this->totalWeeks - 1)));
    }

    public function number(CarbonInterface|string $date): int
    {
        return intdiv((int) $this->firstWeek()->diffInDays(self::monday($date)), 7) + 1;
    }

    /** The label of the exception covering the day, when there is no scheduled activity. */
    public function exceptionOn(CarbonInterface $date): ?string
    {
        $day = $date->toDateString();

        return $this->exceptions->first(fn (array $e) => $e['from'] <= $day && $day <= $e['to'])['label'] ?? null;
    }

    /**
     * Monday to Friday inside the block's dates, without the days the coordinator
     * marked as without scheduled activity: those needing an activity or a mark.
     *
     * @return list<CarbonImmutable>
     */
    public function requiredDays(CarbonInterface $weekStart): array
    {
        $monday = self::monday($weekStart);

        return array_values(array_filter(
            array_map(fn (int $i) => $monday->addDays($i), range(0, 4)),
            fn (CarbonImmutable $day) => $this->contains($day) && $this->exceptionOn($day) === null,
        ));
    }

    /** Whether the week needs a logbook at all (LOG-19). */
    public function isRequired(CarbonInterface $weekStart): bool
    {
        return $this->requiredDays($weekStart) !== [];
    }

    /** The end of the due day after the week (LOG-16). */
    public function dueAt(CarbonInterface $weekStart): CarbonImmutable
    {
        return self::monday($weekStart)->addDays(6 + $this->setting('due_days'))->endOfDay();
    }

    /** The first milestone due in this week or later, else the last one (LOG-7). */
    public function milestoneFor(CarbonInterface $weekStart): ?object
    {
        $monday = self::monday($weekStart)->toDateString();

        return $this->milestones->first(fn ($m) => $m->due_date->toDateString() >= $monday) ?? $this->milestones->last();
    }

    /** Days overdue beyond the threshold for a record written today; 0 when on time (LOG-15). */
    public function lateDays(CarbonInterface $date): int
    {
        $passed = (int) CarbonImmutable::parse($date->toDateString())->diffInDays(CarbonImmutable::today(), false);

        return max(0, $passed - $this->setting('late_after_days'));
    }
}

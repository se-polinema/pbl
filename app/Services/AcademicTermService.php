<?php

namespace App\Services;

use App\Enums\BlockStatus;
use App\Enums\DeliverableStatus;
use App\Enums\LogbookStatus;
use App\Enums\SemesterType;
use App\Models\AcademicTerm;
use App\Models\Defense;
use App\Models\Deliverable;
use App\Models\Logbook;
use App\Models\PblBlock;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Creating and changing academic terms (D81). */
class AcademicTermService
{
    /** The tables whose rows belong to a term. */
    private const REFERRING_TABLES = ['pbl_blocks', 'class_groups', 'class_members', 'student_term_statuses'];

    public function create(array $data): AcademicTerm
    {
        return AcademicTerm::create($this->named($data));
    }

    public function update(AcademicTerm $term, array $data): void
    {
        $term->update($this->named($data));
    }

    public function delete(AcademicTerm $term): void
    {
        if ($term->is_active) {
            throw new \DomainException('The active term cannot be deleted. Activate another one first.');
        }

        if ($this->isReferenced($term)) {
            throw new \DomainException('This term has blocks, classes or student records and cannot be deleted.');
        }

        $term->delete();
    }

    /**
     * Makes this the only active term. Unfinished work of the term being left
     * does not block it, but the admin has to say they have seen it.
     */
    public function activate(AcademicTerm $term, User $actor, bool $acknowledged): void
    {
        DB::transaction(function () use ($term, $actor, $acknowledged) {
            $previous = AcademicTerm::where('is_active', true)->whereKeyNot($term->id)->lockForUpdate()->first();
            $unfinished = $previous ? $this->unfinished($previous) : [];

            if ($unfinished !== [] && ! $acknowledged) {
                throw new \DomainException("{$previous->label} has unfinished work. Confirm that you want to go on.");
            }

            AcademicTerm::where('is_active', true)->whereKeyNot($term->id)->update(['is_active' => false]);
            $term->update(['is_active' => true]);

            activity()->performedOn($term)->causedBy($actor)->withProperties([
                'previous_term_id' => $previous?->id,
                'unfinished' => array_column($unfinished, 'count', 'label'),
                'continued_anyway' => $unfinished !== [],
            ])->log('academic term activated');
        });
    }

    /**
     * What is still open in the term, by kind. Only kinds with something in them.
     *
     * @return list<array{label: string, count: int, items: list<string>}>
     */
    public function unfinished(AcademicTerm $term): array
    {
        $blocks = PblBlock::where('academic_term_id', $term->id)->orderBy('name')->get(['id', 'name', 'status'])->keyBy('id');
        $open = $blocks->reject(fn (PblBlock $block) => $block->status === BlockStatus::Completed);
        $ofTerm = fn ($query) => $query->whereHas('team', fn ($team) => $team->whereIn('pbl_block_id', $blocks->keys()))
            ->with('team:id,pbl_block_id')
            ->get(['id', 'team_id']);
        // How many per block, so that the admin knows whom to ask.
        $perBlock = fn (Collection $rows) => $rows->countBy(fn ($row) => $blocks[$row->team->pbl_block_id]->name)
            ->sortKeys()
            ->map(fn (int $count, string $name) => "{$name}: {$count}")
            ->values()
            ->all();

        $kinds = [
            'Defenses without a verdict' => $ofTerm(Defense::whereNull('verdict')),
            'Deliverables not graded' => $ofTerm(Deliverable::whereIn('status', [
                DeliverableStatus::Submitted, DeliverableStatus::UnderReview, DeliverableStatus::Accepted,
            ])->whereDoesntHave('assessments')),
            'Logbooks waiting for review' => $ofTerm(Logbook::where('status', LogbookStatus::Submitted)),
        ];

        $unfinished = [['label' => 'Blocks not completed', 'count' => $open->count(), 'items' => $open->pluck('name')->values()->all()]];

        foreach ($kinds as $label => $rows) {
            $unfinished[] = ['label' => $label, 'count' => $rows->count(), 'items' => $perBlock($rows)];
        }

        return array_values(array_filter($unfinished, fn (array $kind) => $kind['count'] > 0));
    }

    /** Makes the term's blocks read-only. The active term cannot be closed. */
    public function close(AcademicTerm $term, User $actor): void
    {
        if ($term->is_active) {
            throw new \DomainException('The active term cannot be closed. Activate another one first.');
        }

        $term->forceFill(['closed_at' => now()])->save();

        activity()->performedOn($term)->causedBy($actor)->log('academic term closed');
    }

    public function reopen(AcademicTerm $term, User $actor, string $reason): void
    {
        if (! $term->isClosed()) {
            throw new \DomainException('This term is not closed.');
        }

        $term->forceFill(['closed_at' => null])->save();

        activity()->performedOn($term)->causedBy($actor)->withProperties(['reason' => $reason])->log('academic term reopened');
    }

    public function isReferenced(AcademicTerm $term): bool
    {
        return collect(self::REFERRING_TABLES)
            ->contains(fn (string $table) => DB::table($table)->where('academic_term_id', $term->id)->exists());
    }

    /** Weeks are counted from the start date, so logbooks fix it. */
    public function startIsFixed(AcademicTerm $term): bool
    {
        return DB::table('logbooks')
            ->join('teams', 'teams.id', '=', 'logbooks.team_id')
            ->join('pbl_blocks', 'pbl_blocks.id', '=', 'teams.pbl_block_id')
            ->where('pbl_blocks.academic_term_id', $term->id)
            ->exists();
    }

    /** Name and code are never typed: they follow the semester and year. */
    private function named(array $data): array
    {
        $type = SemesterType::from($data['semester_type']);
        $year = (int) $data['academic_year'];

        return $data + [
            'name' => AcademicTerm::labelFor($type, $year),
            'code' => sprintf('%d/%d-%d', $year, $year + 1, $type === SemesterType::Odd ? 1 : 2),
        ];
    }
}

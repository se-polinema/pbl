<?php

namespace App\Services;

use App\Enums\SemesterType;
use App\Models\AcademicTerm;
use Illuminate\Support\Facades\DB;

/** Creating and changing academic terms (PRD-18). */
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

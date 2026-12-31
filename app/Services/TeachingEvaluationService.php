<?php

namespace App\Services;

use App\Models\PblBlock;
use App\Models\TeachingEvaluation;
use App\Models\User;

class TeachingEvaluationService
{
    private const BLOCK_QUESTIONS    = ['overall', 'relevance', 'methodology', 'support'];
    private const LECTURER_QUESTIONS = ['teaching_quality', 'feedback_quality', 'availability'];

    public function submitBlockEval(PblBlock $block, User $student, array $responses): TeachingEvaluation
    {
        $this->validateRatings($responses, self::BLOCK_QUESTIONS);

        return TeachingEvaluation::updateOrCreate(
            ['pbl_block_id' => $block->id, 'user_id' => $student->id, 'lecturer_id' => null],
            [
                'responses'    => $responses,
                'score'        => $this->computeScore($responses, self::BLOCK_QUESTIONS),
                'submitted_at' => now(),
            ]
        );
    }

    public function submitLecturerEval(PblBlock $block, User $student, User $lecturer, array $responses): TeachingEvaluation
    {
        $this->validateRatings($responses, self::LECTURER_QUESTIONS);

        return TeachingEvaluation::updateOrCreate(
            ['pbl_block_id' => $block->id, 'user_id' => $student->id, 'lecturer_id' => $lecturer->id],
            [
                'responses'    => $responses,
                'score'        => $this->computeScore($responses, self::LECTURER_QUESTIONS),
                'submitted_at' => now(),
            ]
        );
    }

    public function evaluationStatus(PblBlock $block, User $student): array
    {
        $blockDone = TeachingEvaluation::where([
            'pbl_block_id' => $block->id,
            'user_id'      => $student->id,
            'lecturer_id'  => null,
        ])->exists();

        $lecturers = $block->blockLecturers()->with('user')->get();
        $lecturerStatus = $lecturers->map(function ($blockLecturer) use ($block, $student) {
            $done = TeachingEvaluation::where([
                'pbl_block_id' => $block->id,
                'user_id'      => $student->id,
                'lecturer_id'  => $blockLecturer->user_id,
            ])->exists();
            return ['lecturer_id' => $blockLecturer->user_id, 'name' => $blockLecturer->user->name, 'done' => $done];
        });

        return [
            'block_done'      => $blockDone,
            'lecturer_status' => $lecturerStatus,
        ];
    }

    private function validateRatings(array $responses, array $questions): void
    {
        foreach ($questions as $q) {
            if (! isset($responses[$q]) || ! in_array((int) $responses[$q], [1, 2, 3, 4, 5])) {
                throw new \DomainException("Rating for '{$q}' must be 1–5.");
            }
        }
    }

    private function computeScore(array $responses, array $questions): float
    {
        $sum = 0;
        foreach ($questions as $q) {
            $sum += (int) ($responses[$q] ?? 0);
        }
        return round($sum / count($questions), 2);
    }

    public function blockQuestions(): array    { return self::BLOCK_QUESTIONS; }
    public function lecturerQuestions(): array { return self::LECTURER_QUESTIONS; }
}

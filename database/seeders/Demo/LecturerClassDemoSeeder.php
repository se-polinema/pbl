<?php

namespace Database\Seeders\Demo;

use App\Enums\ReviewDecision;
use App\Enums\ReviewState;
use App\Models\BlockLecturer;
use App\Models\ClassGroup;
use App\Models\Logbook;
use App\Models\LogbookReview;
use App\Models\LogbookReviewExpectation;
use App\Models\Team;
use App\Support\Access\Scope;
use Illuminate\Database\Seeder;

/**
 * Gives the lecturers of the current term's blocks their classes. An assignment
 * in a block with none of the lecturer's classes keeps all of them, as does the
 * coordinator's.
 */
class LecturerClassDemoSeeder extends Seeder
{
    use GuardsEnvironment;

    public function run(DemoWorld $world): void
    {
        $this->guardEnvironment();

        foreach (DemoWorld::LECTURER_CLASSES as $key => $names) {
            $assignments = BlockLecturer::with('pblBlock')
                ->where('user_id', $world->user($key)->id)
                ->where('is_coordinator', false)
                ->whereRelation('pblBlock', 'academic_term_id', $world->currentTerm->id)
                ->get();

            foreach ($assignments as $assignment) {
                $assignment->classGroups()->sync(
                    ClassGroup::forBlock($assignment->pblBlock)->whereIn('name', $names)->pluck('id'),
                );
            }
        }

        $this->dropReviewsOfOtherClasses($world);
    }

    /**
     * The logbook seeders ran while every lecturer still had every class. Keeps
     * the reviews and expectations of the lecturers of each team's class; a
     * comment or request of another one passes to one of them.
     */
    private function dropReviewsOfOtherClasses(DemoWorld $world): void
    {
        $teams = Team::whereRelation('block', 'academic_term_id', $world->currentTerm->id)->get();
        $reviewers = app(Scope::class)->reviewersByTeam($teams);

        foreach ($teams as $team) {
            $ids = $reviewers[$team->id]->pluck('id');
            $weeks = Logbook::where('team_id', $team->id)->select('id');

            LogbookReviewExpectation::whereIn('logbook_id', $weeks)->whereNotIn('lecturer_id', $ids)->delete();
            LogbookReview::whereIn('logbook_id', $weeks)->whereNotIn('reviewer_id', $ids)
                ->where('decision', ReviewDecision::Approve)->delete();

            foreach (LogbookReview::whereIn('logbook_id', $weeks)->whereNotIn('reviewer_id', $ids)->get() as $review) {
                $other = $ids->first();

                if ($other === null || LogbookReview::where('logbook_id', $review->logbook_id)->where('reviewer_id', $other)->where('version', $review->version)->exists()) {
                    $review->delete();

                    continue;
                }

                $review->update(['reviewer_id' => $other]);
                LogbookReviewExpectation::where('logbook_id', $review->logbook_id)->where('lecturer_id', $other)
                    ->update(['state' => ReviewState::ReviewedOnTime, 'reviewed_at' => $review->created_at]);
            }
        }
    }
}

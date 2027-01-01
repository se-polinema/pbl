<?php

namespace Database\Seeders\Demo;

use App\Models\BlockLecturer;
use App\Models\ClassGroup;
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
    }
}

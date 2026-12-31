<?php

namespace Database\Seeders\Demo;

use App\Enums\DefenseStatus;
use App\Enums\DefenseVerdict;
use App\Enums\DeliverableStatus;
use App\Enums\OriginalityStatus;
use App\Models\Rubric;
use App\Models\Team;
use App\Services\ContributionService;
use App\Services\DefenseService;
use App\Services\ExpoService;
use App\Services\GradingService;
use App\Services\OriginalityService;
use App\Services\PeerAssessmentService;
use Illuminate\Database\Seeder;

class AssessmentDemoSeeder extends Seeder
{
    use GuardsEnvironment;

    public function run(DemoWorld $world): void
    {
        $this->guardEnvironment();

        $rubrics = [];
        foreach (['finished', 'running', 'new', 'minimal'] as $key) {
            $rubrics[$key] = $this->rubrics($world, $key);
        }

        $this->grades($world, $rubrics, app(GradingService::class));
        $this->peerAndSelf($world, app(PeerAssessmentService::class));
        $this->defenses($world, app(DefenseService::class));
        $this->expo($world, app(ExpoService::class));
        $this->originality($world, app(OriginalityService::class));

        foreach (['finished', 'running', 'minimal'] as $key) {
            foreach ($world->teams[$key] as $team) {
                $world->at($world->now, $world->user('coordinator'), fn () => app(ContributionService::class)->recompute($team));
            }
        }
    }

    /** One rubric per bundled course, its two criteria mapped to the course's two CPMK. */
    private function rubrics(DemoWorld $world, string $key): array
    {
        $block = $world->blocks[$key];

        return $block->courses()->orderBy('courses.id')->get()->map(function ($course) use ($block) {
            $cpmks = $course->cpmks()->orderBy('sort_order')->get();

            $criterion = fn (string $id, string $name, int $weight, string $cpmkId) => [
                'id'      => $id,
                'name'    => $name,
                'cpmk_id' => $cpmkId,
                'weight'  => $weight,
                'levels'  => [
                    ['score' => 4, 'label' => 'Sangat Baik', 'description' => 'Melampaui yang diminta.'],
                    ['score' => 3, 'label' => 'Baik', 'description' => 'Memenuhi yang diminta.'],
                    ['score' => 2, 'label' => 'Cukup', 'description' => 'Sebagian terpenuhi.'],
                    ['score' => 1, 'label' => 'Kurang', 'description' => 'Belum terpenuhi.'],
                ],
            ];

            return $block->rubrics()->create([
                'course_id'  => $course->id,
                'name'       => 'Rubrik '.$course->name,
                'definition' => ['criteria' => [
                    $criterion('c1', 'Analisis dan rancangan', 40, $cpmks[0]->id),
                    $criterion('c2', 'Hasil implementasi', 60, $cpmks[1]->id),
                ]],
                'is_active'  => true,
            ]);
        })->all();
    }

    /**
     * Milestone n is graded with the rubric of course n; the final one with the
     * first rubric by the second lecturer of that course.
     *
     * @param array<string, list<Rubric>> $rubrics
     */
    private function grades(DemoWorld $world, array $rubrics, GradingService $grading): void
    {
        $scores = [['c1' => 4, 'c2' => 4], ['c1' => 4, 'c2' => 3], ['c1' => 3, 'c2' => 3], ['c1' => 3, 'c2' => 2]];

        foreach (['finished', 'running', 'minimal'] as $key) {
            foreach ($world->blocks[$key]->milestones()->get() as $index => $milestone) {
                foreach ($world->teams[$key] as $position => $team) {
                    $deliverable = $team->deliverables()
                        ->where('milestone_id', $milestone->id)
                        ->where('status', DeliverableStatus::Accepted)
                        ->first();

                    if (! $deliverable) {
                        continue;
                    }

                    $evaluator = $index === 3 ? $world->user('lecturer4') : $world->lecturerFor($key, $index);

                    $world->at($milestone->due_date->copy()->addDays(2), $evaluator, fn () => $grading->grade(
                        $rubrics[$key][$index % 3],
                        $team,
                        $evaluator,
                        $scores[($position + $index) % count($scores)],
                        'Hasil sudah baik, rapikan dokumentasi teknisnya.',
                        $deliverable->id,
                    ));
                }
            }
        }
    }

    private function peerAndSelf(DemoWorld $world, PeerAssessmentService $service): void
    {
        foreach (['finished', 'running'] as $key) {
            $milestones = $world->blocks[$key]->milestones()->get()->take(2);

            foreach ($world->teams[$key] as $position => $team) {
                $members = $team->users()->orderBy('team_members.id')->get();

                // In the running block some teams are done, some partly and one not at all.
                $raters = $key === 'finished' ? $members : $members->take([5, 5, 2, 0][$position]);

                foreach ($milestones as $milestone) {
                    foreach ($raters as $rater) {
                        $world->at($milestone->due_date->copy()->addDay(), $rater, function () use ($world, $service, $milestone, $team, $members, $rater) {
                            foreach ($members->where('id', '!=', $rater->id) as $ratee) {
                                $service->submitPeer($milestone, $rater, $ratee, $team, $this->rating($world, $ratee->id));
                            }

                            $service->submitSelf($milestone, $rater, $team, $this->rating($world, $rater->id));
                            $service->submitReflection($milestone, $rater, $team, [
                                'what_went_well'   => 'Pembagian tugas jelas dan komunikasi lancar.',
                                'what_to_improve'  => 'Estimasi waktu pengerjaan masih sering meleset.',
                                'learning_outcome' => 'Memahami cara menerjemahkan kebutuhan pengguna menjadi fitur.',
                                'rating'           => 4,
                            ]);
                        });
                    }
                }
            }
        }
    }

    private function rating(DemoWorld $world, string $userId): array
    {
        [$contribution, $communication, $quality] = match ($userId) {
            $world->strongStudent()->id => [4, 4, 4],
            $world->weakStudent()->id   => [1, 2, 1],
            default                     => [3, 3, 3],
        };

        return compact('contribution', 'communication', 'quality');
    }

    private function defenses(DemoWorld $world, DefenseService $service): void
    {
        $panel = [$world->user('lecturer1'), $world->user('lecturer2'), $world->user('lecturer3')];

        $hold = function (string $key, Team $team, array $panelists, ?DefenseVerdict $verdict) use ($world, $service) {
            $milestone = $world->blocks[$key]->milestones()->get()->last();
            $when      = $milestone->due_date->copy()->setTime(9, 0)->min($world->now);
            $defense   = $world->at($when->copy()->subWeek(), $world->user('coordinator'), fn () => $service->schedule($team, $milestone, [
                'scheduled_at'     => $when,
                'location'         => 'Ruang Sidang 301',
                'duration_minutes' => 90,
                'panel_user_ids'   => array_map(fn ($user) => $user->id, $panelists),
            ]));

            foreach ($panelists as $index => $panelist) {
                $world->at($when->copy()->addHour(), $panelist, fn () => $service->submitScore($defense, $panelist, [
                    'presentation' => $verdict === DefenseVerdict::Fail ? 2 : 4,
                    'q_and_a'      => $verdict === DefenseVerdict::Fail ? 1 : 3,
                    'innovation'   => $index === 1 ? 3 : 4,
                    'impact'       => $verdict === DefenseVerdict::Pass ? 4 : 2,
                ], 'Demo berjalan, jawaban cukup meyakinkan.'));
            }

            if ($verdict) {
                $world->at($when->copy()->addHours(2), $world->user('coordinator'), fn () => $service->setVerdict($defense, $verdict, match ($verdict) {
                    DefenseVerdict::Pass   => 'Memenuhi seluruh kriteria.',
                    DefenseVerdict::Revise => 'Perbaiki laporan akhir sesuai catatan penguji.',
                    DefenseVerdict::Fail   => 'Aplikasi belum dapat digunakan.',
                }));
            }

            return $defense;
        };

        foreach ($world->teams['finished'] as $index => $team) {
            $hold('finished', $team, $panel, $index === 3 ? DefenseVerdict::Revise : DefenseVerdict::Pass);
        }

        [$failed, $ongoing] = $world->teams['minimal'];
        $hold('minimal', $failed, [$world->user('lecturer5')], DefenseVerdict::Fail);
        // Nothing marks a defense as in progress yet.
        $hold('minimal', $ongoing, [$world->user('lecturer5')], null)->update(['status' => DefenseStatus::InProgress]);

        $milestone = $world->blocks['running']->milestones()->get()->last();
        $world->at($world->now, $world->user('coordinator'), fn () => $service->schedule($world->teams['running'][0], $milestone, [
            'scheduled_at'     => $milestone->due_date->copy()->setTime(9, 0),
            'location'         => 'Ruang Sidang 302',
            'duration_minutes' => 90,
            'panel_user_ids'   => array_map(fn ($user) => $user->id, $panel),
        ]));
    }

    private function expo(DemoWorld $world, ExpoService $service): void
    {
        foreach ($world->teams['finished'] as $index => $team) {
            $when = $world->blocks['finished']->milestones()->get()->last()->due_date->copy()->setTime(13, 0);

            $world->at($when, null, function () use ($service, $team, $index) {
                $service->submitVisitorFeedback($team, [
                    'visitor_name' => 'Pengunjung Expo '.($index + 1),
                    'organization' => 'Komunitas Teknologi Demo',
                    'rating'       => 5 - $index % 2,
                    'comment'      => 'Demonya mudah diikuti dan terasa bermanfaat.',
                ]);
                $service->submitIndustryFeedback($team, [
                    'contact_name' => 'Perwakilan Industri Demo',
                    'organization' => 'PT Contoh Nusantara Digital',
                    'rating'       => 4,
                    'comment'      => 'Layak dikembangkan, tambahkan pencatatan audit.',
                ]);
            });
        }
    }

    private function originality(DemoWorld $world, OriginalityService $service): void
    {
        $submit = fn (Team $team) => $world->at($world->now->copy()->subDay(), $team->users()->firstOrFail(), fn () => $service->submitCheck(
            $team,
            $team->deliverables()->where('status', DeliverableStatus::Accepted)->latest('id')->first(),
        ));

        foreach ($world->teams['finished'] as $team) {
            $service->pollCheck($submit($team));
        }

        [$completed, $processing, $pending, $failed] = $world->teams['running'];
        $service->pollCheck($submit($completed));
        $submit($processing);
        // The fake provider only produces processing and completed checks.
        $submit($pending)->update(['status' => OriginalityStatus::Pending]);
        $submit($failed)->update(['status' => OriginalityStatus::Failed]);
    }
}

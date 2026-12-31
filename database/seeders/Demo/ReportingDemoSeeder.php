<?php

namespace Database\Seeders\Demo;

use App\Enums\BlockStatus;
use App\Enums\ProjectStatus;
use App\Enums\TeamStatus;
use App\Models\Consultation;
use App\Models\User;
use App\Notifications\ConsultationScheduled;
use App\Notifications\NotificationTypes;
use App\Services\ObeReportService;
use App\Services\TeachingEvaluationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ReportingDemoSeeder extends Seeder
{
    use GuardsEnvironment;

    public function run(DemoWorld $world, TeachingEvaluationService $evaluations, ObeReportService $reports): void
    {
        $this->guardEnvironment();

        $finished = $world->blocks['finished'];
        $closing  = $finished->milestones()->get()->last()->due_date->copy()->addWeek();

        $this->teachingEvaluations($world, $evaluations, $closing);

        $kaprodi = $world->user('kaprodi');
        $world->at($closing->copy()->addWeek(), $kaprodi, function () use ($reports, $finished, $kaprodi) {
            $reports->finalize($reports->generate($finished, $kaprodi, 'Tambah sesi bimbingan terjadwal dan libatkan mitra sejak proposal.'));
        });
        $world->at($world->now, $kaprodi, fn () => $reports->generate($world->blocks['minimal'], $kaprodi, 'Draf: perjelas kriteria sidang.'));

        // Block, team and project life cycles have no service yet.
        foreach ($world->teams['finished'] as $team) {
            $team->update(['status' => TeamStatus::Completed]);
            $team->project()->firstOrFail()->update(['status' => ProjectStatus::Completed]);
        }
        $finished->update(['status' => BlockStatus::Completed]);
        $world->blocks['running']->update(['status' => BlockStatus::Active]);
        $world->blocks['minimal']->update(['status' => BlockStatus::Grading]);

        $this->notifications($world);
    }

    private function teachingEvaluations(DemoWorld $world, TeachingEvaluationService $service, \Carbon\Carbon $when): void
    {
        $block     = $world->blocks['finished'];
        $lecturers = $block->blockLecturers()->with('user')->get()->pluck('user')->unique('id');

        foreach ($world->cohort('finished') as $index => $student) {
            $score = 4 + $index % 2;

            $world->at($when, $student, function () use ($service, $block, $student, $lecturers, $score) {
                $service->submitBlockEval($block, $student, [
                    'overall' => $score, 'relevance' => 5, 'methodology' => 4, 'support' => $score,
                    'comment' => 'PBL membantu kami belajar bekerja dalam tim nyata.',
                ]);

                foreach ($lecturers as $lecturer) {
                    $service->submitLecturerEval($block, $student, $lecturer, [
                        'teaching_quality' => 4, 'feedback_quality' => $score, 'availability' => 4,
                        'comment' => 'Masukan saat bimbingan jelas.',
                    ]);
                }
            });
        }
    }

    /** Every account ends up with something read and something unread. */
    private function notifications(DemoWorld $world): void
    {
        $consultations = Consultation::orderByDesc('scheduled_at')->take(2)->get();

        foreach ($world->users as $user) {
            // Only students and teams are notified by today's services; top up everyone else.
            for ($i = $user->notifications()->count(); $i < 2; $i++) {
                $this->notify($world, $user, $consultations[$i]);
            }

            foreach ($user->notifications()->latest()->get()->values() as $index => $notification) {
                // Newest unread, then alternating.
                $notification->update(['read_at' => $index % 2 ? $world->now : null]);
            }
        }
    }

    private function notify(DemoWorld $world, User $user, Consultation $consultation): void
    {
        $type = NotificationTypes::aliasFor(ConsultationScheduled::class);
        $when = $world->now->copy()->subHours($user->notifications()->count() + 1);

        $user->notifications()->create([
            'id'         => (string) Str::uuid(),
            'type'       => $type,
            'data'       => (new ConsultationScheduled($consultation))->toArray($user),
            'created_at' => $when,
            'updated_at' => $when,
        ]);
    }
}

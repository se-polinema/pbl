<?php

namespace Database\Seeders\Demo;

use App\Enums\DeliverableStatus;
use App\Enums\RevisionRequestStatus;
use App\Models\Deliverable;
use App\Models\DeliverableTemplate;
use App\Models\Milestone;
use App\Models\Team;
use App\Services\DeliverableService;
use App\Services\MilestoneService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SubmissionsDemoSeeder extends Seeder
{
    use GuardsEnvironment;

    private DemoWorld $world;

    private DeliverableService $deliverables;

    private MilestoneService $milestones;

    public function run(DemoWorld $world, DeliverableService $deliverables, MilestoneService $milestones): void
    {
        $this->guardEnvironment();

        [$this->world, $this->deliverables, $this->milestones] = [$world, $deliverables, $milestones];

        foreach (['finished', 'running', 'new', 'minimal'] as $key) {
            foreach ($world->blocks[$key]->milestones()->get() as $milestone) {
                $this->checklist($milestone);
            }
        }

        foreach ($world->blocks['finished']->milestones()->get() as $index => $milestone) {
            $this->closedMilestone('finished', $milestone, revised: $index === 1 ? 1 : null);
        }

        [$proposal, $first, $second] = $world->blocks['running']->milestones()->get()->all();
        $this->closedMilestone('running', $proposal, revised: 1);
        $this->closedMilestone('running', $first, rejected: 3);
        $this->openMilestone($second);

        $final = $world->blocks['minimal']->milestones()->get();
        foreach ($final->take(3) as $milestone) {
            $this->closedMilestone('minimal', $milestone);
        }
        $this->open('minimal', $final[3]);
    }

    private function checklist(Milestone $milestone): void
    {
        $template = DeliverableTemplate::create([
            'milestone_id' => $milestone->id,
            'title'        => 'Kelengkapan '.$milestone->label,
            'description'  => 'Berkas yang wajib dikumpulkan pada tahap ini.',
        ]);

        foreach (['Dokumen (PDF)', 'Slide presentasi', 'Tautan demo atau prototipe'] as $index => $label) {
            $template->items()->create(['label' => $label, 'sort_order' => $index + 1]);
        }
    }

    private function open(string $key, Milestone $milestone): void
    {
        $this->world->at($this->due($milestone)->subWeeks(3), $this->world->lecturerFor($key), fn () => $this->milestones->openMilestone($milestone));
    }

    /** Every team hands in, gets its gate approved and the milestone is closed. */
    private function closedMilestone(string $key, Milestone $milestone, ?int $revised = null, ?int $rejected = null): void
    {
        $lecturer = $this->world->lecturerFor($key);
        $due      = $this->due($milestone);
        $this->open($key, $milestone);

        foreach ($this->world->teams[$key] as $index => $team) {
            $deliverable = $this->submit($team, $milestone, $due->copy()->subDays(3));
            $this->tick($milestone, $team, 3);

            $this->world->at($due->copy()->subDays(2), $lecturer, function () use ($deliverable, $lecturer, $index, $revised) {
                if ($index === $revised) {
                    $this->deliverables->requestRevision($deliverable, $lecturer, 'Lengkapi analisis risiko dan jadwal pengerjaan.');
                }
            });

            if ($index === $revised) {
                $deliverable = $this->submit($team, $milestone, $due->copy()->subDay(), 'Sudah direvisi sesuai catatan.');
            }

            $this->world->at($due, $lecturer, function () use ($deliverable, $milestone, $team, $lecturer, $index, $rejected) {
                $note = 'Disetujui untuk lanjut.';

                if ($index === $rejected) {
                    $this->deliverables->reject($deliverable, $lecturer, 'Fitur yang dijanjikan belum dapat didemokan.');
                    $note = 'Lanjut dengan catatan: tuntaskan fitur pada milestone berikutnya.';
                } else {
                    $this->deliverables->accept($deliverable, $lecturer);
                }

                $this->milestones->approveGate($team->gates()->where('milestone_id', $milestone->id)->firstOrFail(), $lecturer, $note);

                $feedback = $this->milestones->addFeedback($milestone, $team, $lecturer, 'Pertahankan pencatatan keputusan desain tim.');
                $this->milestones->resolveFeedback($feedback, $team->users()->firstOrFail());
            });
        }

        $this->world->at($due->copy()->addDay(), $lecturer, fn () => $this->milestones->closeMilestone($milestone));
    }

    /** The running milestone: one deliverable in each state a team can be waiting in. */
    private function openMilestone(Milestone $milestone): void
    {
        $lecturer = $this->world->lecturerFor('running');
        $now      = $this->world->now;
        [$submitted, $underReview, $revised, $drafting] = $this->world->teams['running'];
        $this->open('running', $milestone);

        $this->submit($submitted, $milestone, $now->copy()->subDays(2));
        $this->tick($milestone, $submitted, 3);

        // Nothing moves a deliverable to "under review" yet.
        $this->submit($underReview, $milestone, $now->copy()->subDays(4))->update(['status' => DeliverableStatus::UnderReview]);
        $this->tick($milestone, $underReview, 2);

        $deliverable = $this->submit($revised, $milestone, $now->copy()->subDays(8));
        $first       = $this->world->at($now->copy()->subDays(6), $lecturer, fn () => $this->deliverables->requestRevision($deliverable, $lecturer, 'Alur laporan belum mencakup status penanganan.'));
        $this->submit($revised, $milestone, $now->copy()->subDays(3), 'Menambahkan status penanganan.');
        // Nothing marks a request as addressed yet.
        $first->update(['status' => RevisionRequestStatus::Addressed, 'addressed_at' => $now->copy()->subDays(3)]);
        $this->world->at($now->copy()->subDays(1), $lecturer, fn () => $this->deliverables->requestRevision($deliverable->refresh(), $lecturer, 'Sertakan bukti uji untuk tiap status.'));
        $this->tick($milestone, $revised, 1);

        // The submit service always submits; no service saves a draft yet.
        Deliverable::create([
            'team_id'      => $drafting->id,
            'milestone_id' => $milestone->id,
            'title'        => $milestone->label.' '.$drafting->name,
            'description'  => 'Draf, belum dikumpulkan.',
            'status'       => DeliverableStatus::Draft,
        ]);

        $this->world->at($now->copy()->subDay(), $lecturer, function () use ($milestone, $revised, $underReview, $submitted, $lecturer) {
            $this->milestones->rejectGate($revised->gates()->where('milestone_id', $milestone->id)->firstOrFail(), $lecturer, 'Revisi deliverable belum selesai.');
            $this->milestones->addFeedback($milestone, $submitted, $lecturer, 'Tambahkan pengujian untuk perhitungan ringkasan.');
            $feedback = $this->milestones->addFeedback($milestone, $underReview, $lecturer, 'Dasbor perlu filter per gedung.');
            $this->milestones->acknowledgeFeedback($feedback, $underReview->users()->firstOrFail());
        });
    }

    private function submit(Team $team, Milestone $milestone, Carbon $when, string $notes = 'Berkas lengkap terlampir.'): Deliverable
    {
        $leader = $team->leader()->firstOrFail()->user()->firstOrFail();

        return $this->world->at($when, $leader, fn () => $this->deliverables->submit($team, $milestone, $leader, [
            'title'       => $milestone->label.' '.$team->name,
            'description' => 'Dokumen dan demo '.Str::lower($milestone->label).' dari '.$team->name.'.',
            'notes'       => $notes,
        ], [$this->placeholderPdf(Str::slug($milestone->label.' '.$team->name))]));
    }

    private function tick(Milestone $milestone, Team $team, int $count): void
    {
        $member = $team->users()->firstOrFail();

        foreach ($milestone->template->items()->orderBy('sort_order')->take($count)->get() as $item) {
            $this->milestones->toggleChecklist($item, $team, $member);
        }
    }

    private function due(Milestone $milestone): Carbon
    {
        return $milestone->due_date->copy()->setTime(12, 0);
    }

    /** A tiny local file; the media library moves it to the public disk. */
    private function placeholderPdf(string $name): string
    {
        $directory = sys_get_temp_dir().'/pbl-demo-'.Str::random(8);
        mkdir($directory);
        $path = "{$directory}/{$name}.pdf";
        file_put_contents($path, "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 0/Kids[]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n");

        return $path;
    }
}

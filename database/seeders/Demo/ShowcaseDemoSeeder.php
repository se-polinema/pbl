<?php

namespace Database\Seeders\Demo;

use App\Models\Project;
use App\Services\ShowcaseService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ShowcaseDemoSeeder extends Seeder
{
    use GuardsEnvironment;

    public function run(DemoWorld $world, ShowcaseService $service): void
    {
        $this->guardEnvironment();

        $projects = array_map(fn ($team) => $team->project()->firstOrFail(), array_slice($world->teams['finished'], 0, 3));
        $taglines = [
            'Aset kampus tercatat rapi dalam satu tempat.',
            'Antre layanan akademik tanpa menunggu di loket.',
            'Pesan ruang tanpa jadwal bentrok.',
        ];

        foreach ($projects as $index => $project) {
            $world->at($world->now->copy()->subWeeks(8)->addDays($index), $world->user('coordinator'), fn () => $service->publish($project, [
                'tagline'         => $taglines[$index],
                'cover_image_url' => $this->cover($project),
                'story'           => [
                    'problem'    => $project->latestProposal->problem_statement,
                    'solution'   => 'Aplikasi web dengan alur yang disusun bersama pengguna sasaran.',
                    'impact'     => 'Pekerjaan yang semula manual kini selesai dalam hitungan menit.',
                    'tech_stack' => ['Laravel', 'Vue.js', 'PostgreSQL'],
                ],
            ]));
            $project->refresh();
        }

        $service->feature($projects[0], 1);

        foreach ($projects as $index => $project) {
            // Documentation-only address range (RFC 5737).
            for ($visitor = 1; $visitor <= 9 - $index * 3; $visitor++) {
                $service->recordView($project);
                $service->clap($project, '203.0.113.'.($visitor + $index * 20));
            }

            foreach (array_slice($world->cohort('running'), 0, 3 - $index) as $student) {
                $service->follow($project, $student);
            }
        }

        $service->approveComment($service->submitComment($projects[0], 'Keren, apakah bisa dipakai di jurusan lain?', 'Pengunjung Demo'));
        $service->approveComment($service->submitComment($projects[0], 'Alurnya mudah dipahami.', null, $world->student(1)));
        $service->approveComment($service->submitComment($projects[1], 'Sangat membantu saat masa registrasi.', 'Alumni Demo'));
        $service->rejectComment($service->submitComment($projects[1], 'Kunjungi situs promosi kami sekarang juga!', 'Akun Iklan'));
        $service->submitComment($projects[0], 'Apakah kode sumbernya terbuka?', 'Tamu Demo');
    }

    /** A generated placeholder on the public disk. */
    private function cover(Project $project): string
    {
        $path  = 'showcase-covers/'.$project->slug.'.svg';
        $title = htmlspecialchars($project->title, ENT_XML1);

        Storage::disk('public')->put($path, <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" width="1200" height="480" viewBox="0 0 1200 480">
              <rect width="1200" height="480" fill="#1e3a5f"/>
              <text x="60" y="260" fill="#ffffff" font-family="sans-serif" font-size="48">{$title}</text>
            </svg>
            SVG);

        // Relative, so it works under whatever address the app is opened.
        return '/storage/'.$path;
    }
}

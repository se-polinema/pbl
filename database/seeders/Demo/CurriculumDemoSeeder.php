<?php

namespace Database\Seeders\Demo;

use App\Models\Cpl;
use App\Models\Cpmk;
use Illuminate\Database\Seeder;

class CurriculumDemoSeeder extends Seeder
{
    use GuardsEnvironment;

    private const CPLS = [
        'CPL-1' => 'Mampu menganalisis kebutuhan dan menerapkan pengetahuan teknologi informasi.',
        'CPL-2' => 'Mampu merancang dan mengimplementasikan solusi perangkat lunak sesuai kebutuhan.',
        'CPL-3' => 'Mampu bekerja sama dan berkomunikasi dalam tim proyek.',
    ];

    /** CPMK-1 and CPMK-2 of each course, in course order. */
    private const CPMKS = [
        'TI' => [
            ['Mahasiswa mampu menganalisis kebutuhan perangkat lunak.', 'Mahasiswa mampu merancang arsitektur perangkat lunak.'],
            ['Mahasiswa mampu merancang skema basis data yang optimal.', 'Mahasiswa mampu mengimplementasikan query lanjut.'],
            ['Mahasiswa mampu membangun aplikasi web full-stack.', 'Mahasiswa mampu menerapkan keamanan aplikasi web.'],
        ],
        'SIB' => [
            ['Mahasiswa mampu menganalisis kebutuhan informasi manajemen.', 'Mahasiswa mampu merancang sistem informasi manajemen.'],
            ['Mahasiswa mampu memodelkan proses bisnis.', 'Mahasiswa mampu mengusulkan perbaikan proses bisnis.'],
            ['Mahasiswa mampu merancang model bisnis daring.', 'Mahasiswa mampu membangun toko daring.'],
        ],
    ];

    public function run(DemoWorld $world): void
    {
        $this->guardEnvironment();

        foreach (['TI' => $world->ti, 'SIB' => $world->sib] as $code => $program) {
            $cpls = [];
            foreach (self::CPLS as $cplCode => $description) {
                $cpls[] = Cpl::create([
                    'study_program_id' => $program->id,
                    'code'             => $cplCode,
                    'description'      => $description,
                    'sort_order'       => count($cpls) + 1,
                ]);
            }

            foreach ($world->courses[$code] as $index => $course) {
                foreach (self::CPMKS[$code][$index] as $number => $description) {
                    Cpmk::create([
                        'course_id'   => $course->id,
                        'code'        => 'CPMK-'.($number + 1),
                        'description' => $description,
                        'sort_order'  => $number + 1,
                    ])->cpls()->attach($number === 0 ? [$cpls[0]->id, $cpls[2]->id] : [$cpls[1]->id]);
                }
            }
        }
    }
}

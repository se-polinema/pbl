<?php

namespace App\Exports;

use App\Exports\Sheets\CplSheet;
use App\Exports\Sheets\CpmkSheet;
use App\Models\PblBlock;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class GradeReportExport implements WithMultipleSheets
{
    use SanitizesCells;

    public function __construct(private PblBlock $block) {}

    public function sheets(): array
    {
        $teams = $this->block->teams()->with([
            'cpmkAttainments.cpmk',
            'cplAttainments.cpl',
        ])->get();

        $cpmkRows = new Collection();
        $cplRows  = new Collection();

        foreach ($teams as $team) {
            foreach ($team->cpmkAttainments as $attainment) {
                $cpmkRows->push([
                    $team->name,
                    $attainment->cpmk->code ?? '-',
                    $attainment->cpmk->description ?? '-',
                    round($attainment->score, 2),
                    $attainment->computed_at?->format('Y-m-d H:i') ?? '-',
                ]);
            }
            foreach ($team->cplAttainments as $attainment) {
                $cplRows->push([
                    $team->name,
                    $attainment->cpl->code ?? '-',
                    $attainment->cpl->description ?? '-',
                    round($attainment->score, 2),
                    $attainment->computed_at?->format('Y-m-d H:i') ?? '-',
                ]);
            }
        }

        return [
            new CpmkSheet($this->safeRows($cpmkRows)),
            new CplSheet($this->safeRows($cplRows)),
        ];
    }
}

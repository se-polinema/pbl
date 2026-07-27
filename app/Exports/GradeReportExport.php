<?php

namespace App\Exports;

use App\Exports\Sheets\CplSheet;
use App\Exports\Sheets\CpmkSheet;
use App\Models\PblBlock;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class GradeReportExport implements WithMultipleSheets
{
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
            foreach ($team->cpmkAttainments as $att) {
                $cpmkRows->push([
                    $team->name,
                    $att->cpmk->code ?? '-',
                    $att->cpmk->name ?? '-',
                    round($att->score, 2),
                    $att->computed_at?->format('Y-m-d H:i') ?? '-',
                ]);
            }
            foreach ($team->cplAttainments as $att) {
                $cplRows->push([
                    $team->name,
                    $att->cpl->code ?? '-',
                    $att->cpl->name ?? '-',
                    round($att->score, 2),
                    $att->computed_at?->format('Y-m-d H:i') ?? '-',
                ]);
            }
        }

        return [
            new CpmkSheet($cpmkRows),
            new CplSheet($cplRows),
        ];
    }
}

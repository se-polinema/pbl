<?php

namespace App\Services;

use App\Enums\ObeReportStatus;
use App\Models\CplAttainment;
use App\Models\CpmkAttainment;
use App\Models\ObeReport;
use App\Models\PblBlock;
use App\Models\User;

class ObeReportService
{
    public function generate(PblBlock $block, User $generatedBy, ?string $improvementActions = null): ObeReport
    {
        $cpmkSummary = CpmkAttainment::whereHas('team', fn ($q) => $q->where('pbl_block_id', $block->id))
            ->with('cpmk')
            ->get()
            ->groupBy('cpmk_id')
            ->map(function ($items, $cpmkId) {
                $cpmk = $items->first()->cpmk;
                return [
                    'cpmk_id'     => $cpmkId,
                    'code'        => $cpmk?->code,
                    'description' => $cpmk?->description,
                    'avg_score'   => round($items->avg('score'), 2),
                    'teams_count' => $items->count(),
                ];
            })
            ->values()
            ->toArray();

        $cplSummary = CplAttainment::whereHas('team', fn ($q) => $q->where('pbl_block_id', $block->id))
            ->with('cpl')
            ->get()
            ->groupBy('cpl_id')
            ->map(function ($items, $cplId) {
                $cpl = $items->first()->cpl;
                return [
                    'cpl_id'    => $cplId,
                    'code'      => $cpl?->code,
                    'description' => $cpl?->description,
                    'avg_score' => round($items->avg('score'), 2),
                ];
            })
            ->values()
            ->toArray();

        $blockAvg = $block->teachingEvaluations()->whereNull('lecturer_id')->avg('score') ?? 0;
        $blockCount = $block->teachingEvaluations()->whereNull('lecturer_id')->count();

        $lecturerSummary = $block->teachingEvaluations()
            ->whereNotNull('lecturer_id')
            ->get()
            ->groupBy('lecturer_id')
            ->map(function ($items, $lecturerId) {
                $lecturer = $items->first()->lecturer;
                return [
                    'lecturer_id' => $lecturerId,
                    'name'        => $lecturer?->name ?? 'Unknown',
                    'avg_score'   => round($items->avg('score'), 2),
                    'count'       => $items->count(),
                ];
            })
            ->values()
            ->toArray();

        $evalSummary = [
            'block_avg'      => round($blockAvg, 2),
            'block_count'    => $blockCount,
            'lecturer_evals' => $lecturerSummary,
        ];

        return ObeReport::updateOrCreate(
            ['pbl_block_id' => $block->id],
            [
                'generated_by_id'     => $generatedBy->id,
                'cpmk_summary'        => $cpmkSummary,
                'cpl_summary'         => $cplSummary,
                'eval_summary'        => $evalSummary,
                'improvement_actions' => $improvementActions,
                'status'              => ObeReportStatus::Draft,
                'finalized_at'        => null,
            ]
        );
    }

    /** The report as one lecturer may see it: teaching evaluation results of others removed (not persisted). */
    public function onlyEvaluationsOf(ObeReport $report, User $lecturer): ObeReport
    {
        $summary = $report->eval_summary ?? [];
        $summary['lecturer_evals'] = array_values(array_filter(
            $summary['lecturer_evals'] ?? [],
            fn (array $row) => (int) $row['lecturer_id'] === $lecturer->id,
        ));

        return (clone $report)->fill(['eval_summary' => $summary]);
    }

    public function visibleTo(?ObeReport $report, PblBlock $block, User $user): ?ObeReport
    {
        if ($report === null || $user->can('viewAllEvaluations', [ObeReport::class, $block])) {
            return $report;
        }

        return $this->onlyEvaluationsOf($report, $user);
    }

    public function finalize(ObeReport $report, ?string $improvementActions = null): ObeReport
    {
        $report->update([
            'improvement_actions' => $improvementActions ?? $report->improvement_actions,
            'status'              => ObeReportStatus::Finalized,
            'finalized_at'        => now(),
        ]);

        return $report->fresh();
    }
}

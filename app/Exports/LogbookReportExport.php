<?php

namespace App\Exports;

use App\Models\Logbook;
use App\Models\Team;
use App\Support\BlockCalendar;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/** One row per activity and per day without PBL activity. */
class LogbookReportExport implements FromCollection, WithHeadings, WithTitle
{
    use SanitizesCells;

    public function __construct(private Team $team) {}

    public function title(): string
    {
        return 'Logbook ' . $this->team->name;
    }

    public function headings(): array
    {
        return ['Mahasiswa', 'Minggu', 'Tanggal', 'Aktivitas', 'Jam', 'Terlambat (hari)', 'Status Minggu', 'Tanggal Kirim'];
    }

    public function collection(): Collection
    {
        $calendar = BlockCalendar::for($this->team->block);
        $logbooks = $this->team->logbooks()
            ->with(['user', 'activities', 'marks'])
            ->whereNotNull('week_start')
            ->orderBy('week_start')
            ->orderBy('user_id')
            ->get();

        return $this->safeRows($logbooks->flatMap(fn (Logbook $logbook) => $logbook->activities
            ->map(fn ($a) => [$a->activity_date, $a->description, (float) $a->hours, $a->late_days])
            ->concat($logbook->marks->map(fn ($m) => [
                $m->mark_date, 'Tanpa kegiatan PBL: '.$m->reason->value.($m->note ? " ({$m->note})" : ''), 0, $m->late_days,
            ]))
            ->sortBy(fn (array $row) => $row[0]->toDateString())
            ->map(fn (array $row) => [
                $logbook->user->name ?? '-',
                $calendar->number($logbook->week_start),
                $row[0]->toDateString(),
                $row[1],
                $row[2],
                $row[3],
                $logbook->status->value,
                $logbook->submitted_at?->format('Y-m-d H:i') ?? '-',
            ])
            ->values())->values());
    }
}

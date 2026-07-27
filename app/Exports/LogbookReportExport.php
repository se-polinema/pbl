<?php

namespace App\Exports;

use App\Models\Team;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class LogbookReportExport implements FromCollection, WithHeadings, WithTitle
{
    public function __construct(private Team $team) {}

    public function title(): string
    {
        return 'Logbook ' . $this->team->name;
    }

    public function headings(): array
    {
        return ['Mahasiswa', 'Minggu', 'Aktivitas', 'Jam', 'Status', 'Tanggal Kirim'];
    }

    public function collection(): Collection
    {
        $logbooks = $this->team->logbooks()
            ->with('user')
            ->orderBy('week')
            ->get();

        return $logbooks->map(fn ($lb) => [
            $lb->user->name ?? '-',
            $lb->week,
            $lb->activity,
            $lb->hours,
            $lb->status,
            $lb->submitted_at?->format('Y-m-d H:i') ?? '-',
        ]);
    }
}

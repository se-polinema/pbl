<?php

namespace App\Exports\Sheets;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class CpmkSheet implements FromCollection, WithHeadings, WithTitle
{
    public function __construct(private Collection $rows) {}

    public function title(): string
    {
        return 'CPMK Attainment';
    }

    public function headings(): array
    {
        return ['Tim', 'CPMK', 'Deskripsi', 'Skor (0-100)', 'Dihitung'];
    }

    public function collection(): Collection
    {
        return $this->rows;
    }
}

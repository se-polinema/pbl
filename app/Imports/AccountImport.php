<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Reads a spreadsheet of accounts row by row (SEC-26): a file over the row cap
 * is refused as a whole, a bad row is reported and leaves nothing behind. Run it
 * inside a transaction.
 */
abstract class AccountImport implements ToCollection, WithHeadingRow
{
    protected int $imported = 0;

    protected int $skipped = 0;

    /** @var list<array{row: int, reason: string}> */
    private array $rejected = [];

    private int $rows = 0;

    /**
     * @param array<string, string> $data
     * @return string|null why the row was rejected
     */
    abstract protected function importRow(array $data): ?string;

    public function collection(Collection $rows): void
    {
        $max = (int) config('import.max_rows');

        foreach ($rows as $index => $row) {
            $data = array_map(fn ($value) => trim((string) $value), $row->toArray());

            if (implode('', $data) === '') {
                continue;
            }

            // Counted across sheets.
            if (++$this->rows > $max) {
                throw new \DomainException("The file has more than {$max} rows. Split it and import the parts.");
            }

            $reason = $this->importRow($data);

            if ($reason !== null) {
                // Row 1 holds the headings.
                $this->rejected[] = ['row' => $index + 2, 'reason' => $reason];
            }
        }
    }

    public function importedCount(): int { return $this->imported; }

    public function skippedCount(): int { return $this->skipped; }

    /** @return list<array{row: int, reason: string}> */
    public function rejected(): array { return $this->rejected; }
}

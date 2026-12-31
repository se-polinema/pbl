<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** SEC-12: earlier versions logged password hashes; remove them from every stored change set. */
return new class extends Migration
{
    private const COLUMNS = ['properties', 'attribute_changes'];

    private const KEYS = ['password', 'remember_token'];

    public function up(): void
    {
        DB::table('activity_log')->orderBy('id')->chunkById(500, function ($rows) {
            foreach ($rows as $row) {
                $updates = [];

                foreach (self::COLUMNS as $column) {
                    $data = json_decode($row->{$column} ?? '', true);

                    if (! is_array($data)) {
                        continue;
                    }

                    $clean = $this->strip($data);

                    if ($clean !== $data) {
                        $updates[$column] = json_encode($clean);
                    }
                }

                if ($updates !== []) {
                    DB::table('activity_log')->where('id', $row->id)->update($updates);
                }
            }
        });
    }

    /** Irreversible by design: the removed values are credentials. */
    public function down(): void {}

    private function strip(array $data): array
    {
        $data = array_diff_key($data, array_flip(self::KEYS));

        foreach (['attributes', 'old'] as $set) {
            if (is_array($data[$set] ?? null)) {
                $data[$set] = array_diff_key($data[$set], array_flip(self::KEYS));
            }
        }

        return $data;
    }
};

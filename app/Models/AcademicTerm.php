<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\SemesterType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicTerm extends Model
{
    use HasUuids, HasFactory;
    protected $fillable = [
        'code', 'name', 'semester_type', 'academic_year', 'start_date', 'end_date', 'is_active',
    ];

    protected $casts = [
        'start_date'    => 'date',
        'end_date'      => 'date',
        'is_active'     => 'boolean',
        'semester_type' => SemesterType::class,
    ];

    /**
     * Name shown to users, built from the structured columns so that the
     * numeric semester suffix of the code never reaches the screen.
     */
    public function getLabelAttribute(): string
    {
        return self::labelFor($this->semester_type, $this->academic_year);
    }

    public static function labelFor(SemesterType $type, int $year): string
    {
        $semester = match ($type) {
            SemesterType::Odd  => 'Ganjil',
            SemesterType::Even => 'Genap',
        };

        return sprintf('%s %d/%d', $semester, $year, $year + 1);
    }
}

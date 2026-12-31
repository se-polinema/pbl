<?php

namespace App\Models;

use App\Enums\SemesterType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicTerm extends Model
{
    use HasFactory;
    protected $fillable = [
        'code', 'name', 'semester_type', 'academic_year', 'start_date', 'end_date', 'is_active',
    ];

    protected $casts = [
        'start_date'    => 'date',
        'end_date'      => 'date',
        'is_active'     => 'boolean',
        'semester_type' => SemesterType::class,
    ];
}

<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'course_academic_year_id',
        'semester_number',
        'number_of_verticals',
        'total_credits',
        'is_active',
        'created_by',
    ];

    public function courseAcademicYear(): BelongsTo
    {
        return $this->belongsTo(CourseAcademicYear::class);
    }

    public function course(): \Illuminate\Database\Eloquent\Relations\HasOneThrough
    {
        return $this->hasOneThrough(
            Course::class,
            CourseAcademicYear::class,
            'id', // Foreign key on course_academic_years table...
            'id', // Foreign key on courses table...
            'course_academic_year_id', // Local key on semesters table...
            'course_id' // Local key on course_academic_years table...
        );
    }

    public function verticals(): HasMany
    {
        return $this->hasMany(SemesterVertical::class);
    }

    public function courseExamDetails(): HasMany
    {
        return $this->hasMany(CourseExamDetail::class);
    }
}

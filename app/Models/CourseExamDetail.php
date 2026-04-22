<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseExamDetail extends Model
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'exam_id',
        'semester_id',
        'grade_system_id',
        'date_of_commencement',
        'date_of_result',
        'is_active',
        'created_by',
        'updated_by',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function gradeSystem(): BelongsTo
    {
        return $this->belongsTo(GradeSystem::class);
    }

    public function timetables(): HasMany
    {
        return $this->hasMany(ExamTimetable::class);
    }
}

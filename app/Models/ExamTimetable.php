<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamTimetable extends Model
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'course_exam_detail_id',
        'semester_vertical_subject_type_id',
        'exam_date',
        'exam_time',
        'is_changed',
        'is_active',
        'created_by',
    ];

    public function courseExamDetail(): BelongsTo
    {
        return $this->belongsTo(CourseExamDetail::class);
    }

    public function subjectTypeLink(): BelongsTo
    {
        return $this->belongsTo(SemesterVerticalSubjectType::class, 'semester_vertical_subject_type_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ExamTimetableHistory::class);
    }
}

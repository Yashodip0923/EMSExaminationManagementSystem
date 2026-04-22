<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentExamMark extends Model
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'student_exam_registration_id',
        'student_subject_id',
        'semester_vertical_subject_type_id',
        'co_marks',
        'total_obtained_marks',
        'grade_id',
        'is_validated',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'co_marks' => 'array',
    ];

    public function registration(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(StudentExamRegistration::class, 'student_exam_registration_id');
    }

    public function studentSubject(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(StudentSubject::class);
    }

    public function subjectTypeLink(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(SemesterVerticalSubjectType::class, 'semester_vertical_subject_type_id');
    }

    public function grade(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function histories(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StudentExamMarkHistory::class);
    }
}

<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SemesterVerticalSubjectType extends Model
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'semester_vertical_subject_id',
        'subject_type_id',
        'max_marks',
        'min_marks',
        'is_co_wise_marks_entry',
        'is_active',
        'created_by',
    ];

    public function semesterVerticalSubject(): BelongsTo
    {
        return $this->belongsTo(SemesterVerticalSubject::class);
    }

    public function subjectType(): BelongsTo
    {
        return $this->belongsTo(SubjectType::class);
    }
}

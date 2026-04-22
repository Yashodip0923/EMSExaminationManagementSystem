<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubjectTeachingRequest extends Model
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'teacher_id',
        'semester_vertical_subject_type_id',
        'hod_approval',
        'hod_id',
        'exam_committee_approval',
        'exam_committee_id',
        'is_assigned_as_examiner',
        'request_notes',
    ];

    public function teacher(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function subjectTypeLink(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(SemesterVerticalSubjectType::class, 'semester_vertical_subject_type_id');
    }

    public function hod(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'hod_id');
    }

    public function examCommittee(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'exam_committee_id');
    }
}

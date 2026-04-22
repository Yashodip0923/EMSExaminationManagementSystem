<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;

class MarksEntryLock extends Model
{
    use BroadcastsSystemUpdates;
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;

    protected $fillable = [
        'examiner_id',
        'course_exam_detail_id',
        'subject_id',
        'is_locked',
        'locked_at',
        'hod_approval_status',
        'hod_id',
        'hod_approved_at',
        'committee_approval_status',
        'committee_id',
        'committee_approved_at',
    ];

    public function hod()
    {
        return $this->belongsTo(User::class, 'hod_id');
    }

    public function committee()
    {
        return $this->belongsTo(User::class, 'committee_id');
    }

    public function auditLogs()
    {
        return MarksEntryAuditLog::where('course_exam_detail_id', $this->course_exam_detail_id)
            ->where('subject_id', $this->subject_id);
    }

    public function examiner(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'examiner_id');
    }
}

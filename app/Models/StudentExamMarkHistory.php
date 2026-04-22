<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentExamMarkHistory extends Model
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'student_exam_mark_id',
        'old_co_marks',
        'old_total_marks',
        'new_co_marks',
        'new_total_marks',
        'reason',
        'changed_by',
        'is_active',
    ];

    protected $casts = [
        'old_co_marks' => 'array',
        'new_co_marks' => 'array',
    ];

    public function mark(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(StudentExamMark::class, 'student_exam_mark_id');
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}

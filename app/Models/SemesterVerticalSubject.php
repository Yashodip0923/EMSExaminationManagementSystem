<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SemesterVerticalSubject extends Model
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'semester_vertical_id',
        'subject_id',
        'subject_code',
        'credits',
        'subject_fee',
        'max_marks',
        'min_marks',
        'number_of_cos',
        'is_active',
        'created_by',
        'updated_by',
    ];

    public function semesterVertical(): BelongsTo
    {
        return $this->belongsTo(SemesterVertical::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function subjectTypes(): HasMany
    {
        return $this->hasMany(SemesterVerticalSubjectType::class);
    }
}

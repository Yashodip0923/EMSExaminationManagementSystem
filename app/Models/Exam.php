<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'exam_type_id',
        'month',
        'year',
        'is_active',
        'created_by',
        'updated_by',
    ];

    public function examType(): BelongsTo
    {
        return $this->belongsTo(ExamType::class);
    }

    public function courseExamDetails(): HasMany
    {
        return $this->hasMany(CourseExamDetail::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

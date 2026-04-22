<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SemesterVertical extends Model
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'semester_id',
        'vertical_id',
        'total_credits',
        'created_by',
        'updated_by',
    ];

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function vertical(): BelongsTo
    {
        return $this->belongsTo(SubjectVertical::class);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(SemesterVerticalSubject::class);
    }
}

<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;

class ProgramOutcome extends Model
{
    use BroadcastsSystemUpdates;
    use \Illuminate\Database\Eloquent\Concerns\HasUlids, \Illuminate\Database\Eloquent\SoftDeletes;

    protected $fillable = [
        'course_id',
        'po_no',
        'description',
        'is_active',
        'created_by',
    ];

    public function course(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}

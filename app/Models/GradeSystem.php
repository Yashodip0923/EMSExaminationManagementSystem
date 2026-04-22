<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradeSystem extends Model
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'name',
        'total_grades',
        'created_by',
        'updated_by',
    ];

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function courseExamDetails(): HasMany
    {
        return $this->hasMany(CourseExamDetail::class);
    }
}

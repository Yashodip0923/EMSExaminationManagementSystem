<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'title',
        'start_date',
        'end_date',
        'is_active',
        'created_by',
    ];

    public function courseAcademicYears(): HasMany
    {
        return $this->hasMany(CourseAcademicYear::class);
    }

    public function departmentTeachers(): HasMany
    {
        return $this->hasMany(DepartmentTeacher::class);
    }

    public function departmentHods(): HasMany
    {
        return $this->hasMany(DepartmentHod::class);
    }
}

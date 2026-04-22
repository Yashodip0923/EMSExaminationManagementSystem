<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;

class StudentEducation extends Model
{
    use BroadcastsSystemUpdates;
    protected $table = 'student_education';
    protected $guarded = [];

    public function qualification()
    {
        return $this->belongsTo(EducationQualification::class, 'education_qualification_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;

class EducationQualification extends Model
{
    use BroadcastsSystemUpdates;
    protected $guarded = [];

    public function level()
    {
        return $this->belongsTo(EducationLevel::class, 'education_level_id');
    }
}

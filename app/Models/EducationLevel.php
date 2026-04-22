<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;

class EducationLevel extends Model
{
    use BroadcastsSystemUpdates;
    protected $guarded = [];

    public function qualifications()
    {
        return $this->hasMany(EducationQualification::class)->orderBy('sequence_order');
    }
}

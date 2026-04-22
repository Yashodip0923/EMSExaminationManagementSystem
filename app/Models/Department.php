<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'is_active',
    ];

    public function programs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Program::class);
    }

    public function staff(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DepartmentTeacher::class);
    }

    public function hods(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DepartmentHod::class);
    }
}

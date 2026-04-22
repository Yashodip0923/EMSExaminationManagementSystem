<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\SoftDeletes;

class Country extends Model
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'name',
        'iso_code',
        'is_active',
    ];

    public function states(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(State::class);
    }
}

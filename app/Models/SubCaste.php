<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubCaste extends Model
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'caste_id',
        'name',
        'is_active',
    ];

    public function caste(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Caste::class);
    }
}

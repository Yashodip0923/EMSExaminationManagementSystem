<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;

class SystemFreeze extends Model
{
    use BroadcastsSystemUpdates;
    use \Illuminate\Database\Eloquent\Concerns\HasUlids, \Illuminate\Database\Eloquent\SoftDeletes;

    protected $fillable = [
        'freeze_type',
        'target_id',
        'is_frozen',
        'freeze_reason',
        'action_by',
    ];

    public function principal()
    {
        return $this->belongsTo(User::class, 'action_by');
    }
}

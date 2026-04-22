<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Spatie\Permission\Models\Role as SpatieRole;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use App\Traits\LogsActivity;

class Role extends SpatieRole
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes, LogsActivity;

    protected $fillable = [
        'name', 'guard_name', 'description', 'is_active', 'created_by'
    ];

    public function __construct(array $attributes = [])
    {
        $attributes['guard_name'] = $attributes['guard_name'] ?? config('auth.defaults.guard');
        parent::__construct($attributes);
    }
}

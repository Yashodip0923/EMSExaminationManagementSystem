<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class RoleHasPermission extends Pivot
{
    use BroadcastsSystemUpdates;
    use HasUlids;
    
    protected $table = 'role_has_permissions';
    public $incrementing = false;
    protected $keyType = 'string';
}

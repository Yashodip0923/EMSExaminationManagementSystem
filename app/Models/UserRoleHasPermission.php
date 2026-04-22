<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Concerns\HasUlids;

class UserRoleHasPermission extends MorphPivot
{
    use BroadcastsSystemUpdates;
    use HasUlids;
    
    protected $table = 'user_role_has_permissions';
    public $incrementing = false;
    protected $keyType = 'string';

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) \Illuminate\Support\Str::ulid();
            }
        });
    }
}

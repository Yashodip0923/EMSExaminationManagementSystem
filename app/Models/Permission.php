<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Spatie\Permission\Models\Permission as SpatiePermission;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use App\Traits\LogsActivity;

class Permission extends SpatiePermission
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes, LogsActivity;

    protected $fillable = [
        'category_id', 'name', 'guard_name', 'description', 'is_active', 'created_by'
    ];

    public function __construct(array $attributes = [])
    {
        $attributes['guard_name'] = $attributes['guard_name'] ?? config('auth.defaults.guard');
        parent::__construct($attributes);
    }

    public function category()
    {
        return $this->belongsTo(PermissionCategory::class, 'category_id');
    }
}

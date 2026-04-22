<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\SoftDeletes;

class Caste extends Model
{
    use BroadcastsSystemUpdates;
    use HasUlids, SoftDeletes;

    protected $fillable = [
        'category_name',
        'is_active',
    ];

    public function subCastes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SubCaste::class);
    }
}

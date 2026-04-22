<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    use BroadcastsSystemUpdates;
    use \Illuminate\Database\Eloquent\Concerns\HasUlids;

    protected $fillable = [
        'question',
        'answer',
        'category',
        'is_active',
    ];
}

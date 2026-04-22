<?php

namespace App\Traits;

use App\Events\SystemDataUpdated;

trait BroadcastsSystemUpdates
{
    public static function bootBroadcastsSystemUpdates()
    {
        static::saved(function ($model) {
            try {
                broadcast(new SystemDataUpdated($model->getTable(), 'saved'))->toOthers();
            } catch (\Exception $e) {
                // Fail silently if broadcasting server (Reverb) is unreachable
            }
        });

        static::deleted(function ($model) {
            try {
                if (method_exists($model, 'trashed') && !$model->trashed()) {
                     // Hard delete
                     broadcast(new SystemDataUpdated($model->getTable(), 'hard_deleted'))->toOthers();
                } else {
                     // Soft delete
                     broadcast(new SystemDataUpdated($model->getTable(), 'soft_deleted'))->toOthers();
                }
            } catch (\Exception $e) {
                // Fail silently
            }
        });
        
        if (method_exists(static::class, 'restored')) {
            static::restored(function ($model) {
                try {
                    broadcast(new SystemDataUpdated($model->getTable(), 'restored'))->toOthers();
                } catch (\Exception $e) {}
            });
        }
    }
}

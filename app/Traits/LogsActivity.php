<?php

namespace App\Traits;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

trait LogsActivity
{
    protected static function bootLogsActivity()
    {
        static::created(function ($model) {
            $model->logActivity('created');
        });

        static::updated(function ($model) {
            $model->logActivity('updated');
        });

        static::deleted(function ($model) {
            $model->logActivity('deleted');
        });
    }

    public function logActivity(string $description, ?array $properties = null)
    {
        // Don't log if running in console (e.g. seeding) unless desired
        if (app()->runningInConsole() && !config('app.debug')) {
            return;
        }

        $properties = $properties ?? $this->getActivityLogProperties($description);

        ActivityLog::create([
            'log_name' => $this->getTable(),
            'description' => $description,
            'subject_id' => $this->id,
            'subject_type' => get_class($this),
            'causer_id' => Auth::id(),
            'causer_type' => Auth::check() ? get_class(Auth::user()) : null,
            'properties' => $properties,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    protected function getActivityLogProperties(string $description): array
    {
        if ($description === 'updated') {
            return [
                'old' => array_intersect_key($this->getOriginal(), $this->getDirty()),
                'attributes' => $this->getDirty(),
            ];
        }

        if ($description === 'created') {
            return [
                'attributes' => $this->toArray(),
            ];
        }

        return [];
    }
}

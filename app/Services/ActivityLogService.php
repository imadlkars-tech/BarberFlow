<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogService
{
    public function record(
        string $action,
        ?Model $model = null,
        array $oldValues = [],
        array $newValues = [],
        ?int $userId = null
    ): ActivityLog {
        return ActivityLog::create([
            'organization_id' => $this->resolveOrganizationId($model),
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'model_type' => $model ? $model::class : null,
            'model_id' => $model?->getKey(),
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }

    private function resolveOrganizationId(?Model $model): ?int
    {
        if (app()->has('org_id')) {
            return (int) app('org_id');
        }

        if ($model && array_key_exists('organization_id', $model->getAttributes())) {
            return $model->organization_id ? (int) $model->organization_id : null;
        }

        if ($model instanceof User) {
            return $model->organizations()
                ->where('organizations.is_active', true)
                ->orderBy('organizations.id')
                ->value('organizations.id');
        }

        return null;
    }
}

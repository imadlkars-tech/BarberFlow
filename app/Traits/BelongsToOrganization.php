<?php

namespace App\Traits;

use App\Models\Organization;
use App\Scopes\OrganizationScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToOrganization
{
    /**
     * Boot the trait — attach global scope + auto-fill organization_id.
     */
    protected static function bootBelongsToOrganization(): void
    {
        // Auto-filter all queries to current org
        static::addGlobalScope(new OrganizationScope());

        // Auto-fill organization_id on create
        static::creating(function ($model): void {
            if (empty($model->organization_id)) {
                if (app()->has('org_id')) {
                    $model->organization_id = app('org_id');
                } elseif (app()->runningUnitTests()) {
                    $model->organization_id = Organization::query()
                        ->orderBy('id')
                        ->value('id');
                }
            }
        });

        // Prevent cross-org saves (paranoid check)
        static::saving(function ($model): void {
            if (
                app()->has('org_id')
                && $model->organization_id
                && (int) $model->organization_id !== (int) app('org_id')
            ) {
                throw new \RuntimeException(
                    sprintf(
                        'Cross-organization write detected! Model org [%s] !== current org [%s]',
                        $model->organization_id,
                        app('org_id')
                    )
                );
            }
        });
    }

    /**
     * Escape hatch for super-admin cross-org queries.
     */
    public static function forOrganization(int $orgId)
    {
        return static::withoutGlobalScope(OrganizationScope::class)
            ->where((new static)->getTable() . '.organization_id', $orgId);
    }

    /**
     * Super-admin: query all orgs.
     */
    public static function acrossOrganizations()
    {
        return static::withoutGlobalScope(OrganizationScope::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}

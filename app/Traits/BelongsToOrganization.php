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
                $model->organization_id = static::resolveOrganizationIdForModel($model);
            }
        });

        // Prevent cross-org saves (paranoid check)
        static::saving(function ($model): void {
            if (empty($model->organization_id)) {
                $model->organization_id = static::resolveOrganizationIdForModel($model);
            }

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

    protected static function resolveOrganizationIdForModel($model): ?int
    {
        if (app()->has('org_id')) {
            return (int) app('org_id');
        }

        $attributes = $model->getAttributes();

        foreach (static::organizationParentMap() as $attribute => $modelClass) {
            if (empty($attributes[$attribute])) {
                continue;
            }

            $organizationId = static::organizationIdFromParent($modelClass, $attributes[$attribute]);

            if ($organizationId) {
                return $organizationId;
            }
        }

        if (! empty($attributes['user_id'])) {
            $organizationId = static::organizationIdFromUser($attributes['user_id']);

            if ($organizationId) {
                return $organizationId;
            }
        }

        if (app()->runningUnitTests()) {
            return Organization::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->value('id') ?: Organization::query()->orderBy('id')->value('id');
        }

        return null;
    }

    protected static function organizationParentMap(): array
    {
        return [
            'reservation_id' => \App\Models\Reservation::class,
            'payment_id' => \App\Models\Payment::class,
            'conversation_id' => \App\Models\Conversation::class,
            'message_id' => \App\Models\Message::class,
            'subscription_id' => \App\Models\Subscription::class,
            'loyalty_transaction_id' => \App\Models\LoyaltyTransaction::class,
            'barber_id' => \App\Models\Barber::class,
        ];
    }

    protected static function organizationIdFromParent(string $modelClass, mixed $id): ?int
    {
        if (! is_numeric($id)) {
            return null;
        }

        $query = $modelClass::withoutGlobalScope(OrganizationScope::class);

        if (in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($modelClass), true)) {
            $query->withTrashed();
        }

        $organizationId = $query
            ->whereKey((int) $id)
            ->value('organization_id');

        return $organizationId ? (int) $organizationId : null;
    }

    protected static function organizationIdFromUser(mixed $userId): ?int
    {
        if (! is_numeric($userId)) {
            return null;
        }

        $user = \App\Models\User::withTrashed()->find((int) $userId);

        $organizationId = $user?->organizations()
            ->where('organizations.is_active', true)
            ->orderBy('organizations.id')
            ->value('organizations.id');

        return $organizationId ? (int) $organizationId : null;
    }
}

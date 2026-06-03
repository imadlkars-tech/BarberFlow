<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = [
        'reservation_reminders',
        'loyalty_transactions',
        'loyalty_redemptions',
        'ai_recommendations',
        'customer_segments',
        'prediction_snapshots',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'organization_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('organization_id')
                    ->nullable()
                    ->constrained('organizations')
                    ->cascadeOnDelete();
            });
        }

        $this->backfillReservationReminders();
        $this->backfillLoyaltyTransactions();
        $this->backfillLoyaltyRedemptions();
        $this->backfillUserScopedTable('ai_recommendations');
        $this->backfillUserScopedTable('customer_segments');
        $this->backfillPredictionSnapshots();
        $this->rebuildReservationSlotUniqueIndex();
    }

    public function down(): void
    {
        foreach (array_reverse($this->tables) as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'organization_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('organization_id');
            });
        }

        $this->restoreReservationSlotUniqueIndex();
    }

    private function backfillReservationReminders(): void
    {
        if (! $this->canBackfill('reservation_reminders') || ! Schema::hasTable('reservations')) {
            return;
        }

        DB::table('reservation_reminders')
            ->select(['id', 'reservation_id'])
            ->orderBy('id')
            ->each(function ($reminder): void {
                $organizationId = DB::table('reservations')
                    ->where('id', $reminder->reservation_id)
                    ->value('organization_id');

                $this->updateOrganization('reservation_reminders', $reminder->id, $organizationId);
            });
    }

    private function backfillLoyaltyTransactions(): void
    {
        if (! $this->canBackfill('loyalty_transactions')) {
            return;
        }

        DB::table('loyalty_transactions')
            ->select(['id', 'user_id', 'reservation_id'])
            ->orderBy('id')
            ->each(function ($transaction): void {
                $organizationId = null;

                if ($transaction->reservation_id && Schema::hasTable('reservations')) {
                    $organizationId = DB::table('reservations')
                        ->where('id', $transaction->reservation_id)
                        ->value('organization_id');
                }

                $organizationId ??= $this->organizationIdForUser($transaction->user_id);

                $this->updateOrganization('loyalty_transactions', $transaction->id, $organizationId);
            });
    }

    private function backfillLoyaltyRedemptions(): void
    {
        if (! $this->canBackfill('loyalty_redemptions')) {
            return;
        }

        DB::table('loyalty_redemptions')
            ->select(['id', 'user_id', 'reservation_id', 'loyalty_transaction_id'])
            ->orderBy('id')
            ->each(function ($redemption): void {
                $organizationId = null;

                if ($redemption->reservation_id && Schema::hasTable('reservations')) {
                    $organizationId = DB::table('reservations')
                        ->where('id', $redemption->reservation_id)
                        ->value('organization_id');
                }

                if (! $organizationId && Schema::hasTable('loyalty_transactions')) {
                    $organizationId = DB::table('loyalty_transactions')
                        ->where('id', $redemption->loyalty_transaction_id)
                        ->value('organization_id');
                }

                $organizationId ??= $this->organizationIdForUser($redemption->user_id);

                $this->updateOrganization('loyalty_redemptions', $redemption->id, $organizationId);
            });
    }

    private function backfillUserScopedTable(string $tableName): void
    {
        if (! $this->canBackfill($tableName)) {
            return;
        }

        DB::table($tableName)
            ->select(['id', 'user_id'])
            ->orderBy('id')
            ->each(function ($row) use ($tableName): void {
                $this->updateOrganization($tableName, $row->id, $this->organizationIdForUser($row->user_id));
            });
    }

    private function backfillPredictionSnapshots(): void
    {
        if (! $this->canBackfill('prediction_snapshots')) {
            return;
        }

        DB::table('prediction_snapshots')
            ->select(['id', 'barber_id'])
            ->orderBy('id')
            ->each(function ($snapshot): void {
                $organizationId = null;

                if ($snapshot->barber_id && Schema::hasTable('barbers')) {
                    $organizationId = DB::table('barbers')
                        ->where('id', $snapshot->barber_id)
                        ->value('organization_id');
                }

                $this->updateOrganization('prediction_snapshots', $snapshot->id, $organizationId);
            });
    }

    private function canBackfill(string $tableName): bool
    {
        return Schema::hasTable($tableName)
            && Schema::hasColumn($tableName, 'organization_id');
    }

    private function updateOrganization(string $tableName, int $rowId, mixed $organizationId): void
    {
        $organizationId ??= $this->defaultOrganizationId();

        if (! $organizationId) {
            return;
        }

        DB::table($tableName)
            ->where('id', $rowId)
            ->update(['organization_id' => (int) $organizationId]);
    }

    private function organizationIdForUser(mixed $userId): ?int
    {
        if (! $userId || ! Schema::hasTable('organization_users')) {
            return $this->defaultOrganizationId();
        }

        return DB::table('organization_users')
            ->join('organizations', 'organizations.id', '=', 'organization_users.organization_id')
            ->where('organization_users.user_id', $userId)
            ->where('organizations.is_active', true)
            ->orderBy('organizations.id')
            ->value('organizations.id') ?: $this->defaultOrganizationId();
    }

    private function defaultOrganizationId(): ?int
    {
        if (! Schema::hasTable('organizations')) {
            return null;
        }

        $organizationId = DB::table('organizations')
            ->where('is_active', true)
            ->orderBy('id')
            ->value('id');

        if ($organizationId) {
            return (int) $organizationId;
        }

        return (int) DB::table('organizations')->insertGetId([
            'name' => 'Default Organization',
            'slug' => 'default-org-' . str()->random(8),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function rebuildReservationSlotUniqueIndex(): void
    {
        if (! Schema::hasTable('reservations')) {
            return;
        }

        if (! in_array(DB::getDriverName(), ['sqlite', 'pgsql'], true)) {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS idx_barber_slot_unique');
        DB::statement(
            "CREATE UNIQUE INDEX idx_barber_slot_unique ON reservations (barber_id, reservation_date, start_time) WHERE status != 'cancelled' AND deleted_at IS NULL"
        );
    }

    private function restoreReservationSlotUniqueIndex(): void
    {
        if (! Schema::hasTable('reservations')) {
            return;
        }

        if (! in_array(DB::getDriverName(), ['sqlite', 'pgsql'], true)) {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS idx_barber_slot_unique');
        DB::statement(
            'CREATE UNIQUE INDEX idx_barber_slot_unique ON reservations (barber_id, reservation_date, start_time)'
        );
    }
};

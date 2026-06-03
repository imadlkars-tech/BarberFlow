<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The tables to add organization_id to.
     */
    protected array $tables = [
        'barbers', 'barber_shops', 'hairstyles', 'services',
        'reservations', 'payments', 'reviews', 'schedules', 'schedule_exceptions',
        'conversations', 'messages', 'notifications', 'activity_logs', 'webhook_events',
        'loyalty_points', 'loyalty_transactions', 'loyalty_redemptions',
        'subscriptions', 'invoices', 'sms_deliveries', 'reservation_reminders',
        'ai_recommendations', 'customer_segments', 'prediction_snapshots'
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create a default organization to avoid breaking existing data
        $defaultOrgId = DB::table('organizations')->insertGetId([
            'name' => 'Default Organization',
            'slug' => 'default-org',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Assign all existing users to the default organization
        $userIds = DB::table('users')->pluck('id');
        $orgUsers = [];
        foreach ($userIds as $userId) {
            $orgUsers[] = [
                'organization_id' => $defaultOrgId,
                'user_id' => $userId,
                'role' => 'admin',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        if (!empty($orgUsers)) {
            DB::table('organization_users')->insert($orgUsers);
        }

        // 3. Add organization_id to tables and set default value
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'organization_id')) {
                Schema::table($tableName, function (Blueprint $table) use ($defaultOrgId) {
                    // We make it nullable first to not break on create, then update, then enforce if needed.
                    $table->foreignId('organization_id')->nullable()->after('id')->constrained('organizations')->cascadeOnDelete();
                });
                
                // Backfill
                DB::table($tableName)->update(['organization_id' => $defaultOrgId]);
            }
        }
        
        // Activity logs should have set null on delete. The others we cascade or restrict.
        // For now, cascadeOnDelete is standard, but in production we might tune this.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'organization_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropForeign(['organization_id']);
                    $table->dropColumn('organization_id');
                });
            }
        }
        
        DB::table('organization_users')->truncate();
        DB::table('organizations')->truncate();
    }
};

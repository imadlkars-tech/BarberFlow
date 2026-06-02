<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loyalty_points', function (Blueprint $table) {
            $table->unsignedInteger('total_earned')->default(0)->after('points');
            $table->unsignedInteger('total_redeemed')->default(0)->after('total_earned');
            $table->unsignedInteger('total_expired')->default(0)->after('total_redeemed');
            $table->string('tier')->default('bronze')->after('total_expired');
            $table->timestamp('tier_updated_at')->nullable()->after('tier');
            $table->timestamp('last_earned_at')->nullable()->after('tier_updated_at');

            $table->index('user_id');
            $table->index('tier');
        });

        // Data migration: seed loyalty_transactions from existing loyalty_points balances
        // This converts the existing simple balance into proper ledger entries.
        $existing = DB::table('loyalty_points')->where('points', '>', 0)->get();

        foreach ($existing as $lp) {
            DB::table('loyalty_transactions')->insert([
                'user_id'       => $lp->user_id,
                'type'          => 'earn',
                'points'        => $lp->points,
                'balance_after' => $lp->points,
                'description'   => 'Migrated from Phase 1 loyalty balance',
                'reservation_id' => null,
                'expires_at'    => now()->addDays((int) config('loyalty.expiry_days', 365)),
                'created_at'    => $lp->updated_at ?? $lp->created_at,
                'updated_at'    => $lp->updated_at ?? $lp->created_at,
            ]);

            // Sync total_earned with existing balance
            DB::table('loyalty_points')
                ->where('id', $lp->id)
                ->update(['total_earned' => $lp->points]);
        }
    }

    public function down(): void
    {
        Schema::table('loyalty_points', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropIndex(['tier']);
            $table->dropColumn([
                'total_earned',
                'total_redeemed',
                'total_expired',
                'tier',
                'tier_updated_at',
                'last_earned_at',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite' || $driver === 'pgsql') {
            // Drop existing unique constraint/index
            DB::statement('DROP INDEX IF EXISTS idx_barber_slot_unique');
            
            // Create a conditional unique index that ignores cancelled or soft-deleted bookings
            DB::statement("CREATE UNIQUE INDEX idx_barber_slot_unique ON reservations (barber_id, reservation_date, start_time) WHERE status != 'cancelled' AND deleted_at IS NULL");
        } else {
            // Other drivers
            try {
                Schema::table('reservations', function (Blueprint $table) {
                    $table->dropUnique('idx_barber_slot_unique');
                });
            } catch (Throwable) {
                // If it doesn't exist
            }
            
            DB::statement("CREATE UNIQUE INDEX idx_barber_slot_unique ON reservations (barber_id, reservation_date, start_time) WHERE status != 'cancelled' AND deleted_at IS NULL");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite' || $driver === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS idx_barber_slot_unique');
            // Re-create the standard unique index covering all bookings (original state)
            DB::statement("CREATE UNIQUE INDEX idx_barber_slot_unique ON reservations (barber_id, reservation_date, start_time)");
        } else {
            try {
                DB::statement('DROP INDEX IF EXISTS idx_barber_slot_unique');
            } catch (Throwable) {}

            Schema::table('reservations', function (Blueprint $table) {
                $table->unique(['barber_id', 'reservation_date', 'start_time'], 'idx_barber_slot_unique');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite' || $driver === 'pgsql') {
            // Partial unique index to allow re-booking cancelled reservations
            DB::statement("CREATE UNIQUE INDEX idx_barber_slot_unique ON reservations (barber_id, reservation_date, start_time) WHERE status != 'cancelled'");
        } else {
            // Fallback for MySQL which does not support partial indexes natively
            Schema::table('reservations', function (Blueprint $table) {
                $table->unique(['barber_id', 'reservation_date', 'start_time'], 'idx_barber_slot_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite' || $driver === 'pgsql') {
            DB::statement("DROP INDEX idx_barber_slot_unique");
        } else {
            Schema::table('reservations', function (Blueprint $table) {
                $table->dropUnique('idx_barber_slot_unique');
            });
        }
    }
};

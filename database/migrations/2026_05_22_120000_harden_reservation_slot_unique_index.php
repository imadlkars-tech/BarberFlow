<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite' || $driver === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS idx_barber_slot_unique');
        } else {
            try {
                Schema::table('reservations', function (Blueprint $table) {
                    $table->dropUnique('idx_barber_slot_unique');
                });
            } catch (Throwable) {
                // Fresh databases may not have the previous index name yet.
            }
        }

        Schema::table('reservations', function (Blueprint $table) {
            $table->unique(['barber_id', 'reservation_date', 'start_time'], 'idx_barber_slot_unique');
        });
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite' || $driver === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS idx_barber_slot_unique');
            DB::statement("CREATE UNIQUE INDEX idx_barber_slot_unique ON reservations (barber_id, reservation_date, start_time) WHERE status != 'cancelled'");

            return;
        }

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropUnique('idx_barber_slot_unique');
            $table->unique(['barber_id', 'reservation_date', 'start_time'], 'idx_barber_slot_unique');
        });
    }
};

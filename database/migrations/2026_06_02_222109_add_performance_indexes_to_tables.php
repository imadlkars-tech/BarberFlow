<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->index(['barber_id', 'reservation_date'], 'idx_res_barber_date');
            $table->index(['status', 'reservation_date'], 'idx_res_status_date');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index(['reservation_id', 'status'], 'idx_pay_res_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropIndex('idx_res_barber_date');
            $table->dropIndex('idx_res_status_date');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('idx_pay_res_status');
        });
    }
};

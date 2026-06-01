<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->timestamp('checked_in_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('no_show_marked_at')->nullable();
            $table->unique('qr_code');
        });

        DB::table('reservations')
            ->whereNull('qr_code')
            ->orderBy('id')
            ->get(['id'])
            ->each(function ($reservation): void {
                DB::table('reservations')
                    ->where('id', $reservation->id)
                    ->update(['qr_code' => Str::random(48)]);
            });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropUnique(['qr_code']);
            $table->dropConstrainedForeignId('checked_in_by');
            $table->dropColumn(['checked_in_at', 'no_show_marked_at']);
        });
    }
};

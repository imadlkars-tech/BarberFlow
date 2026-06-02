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
        Schema::create('sms_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type'); // e.g., 'confirmation', 'cancellation', 'reminder_24h'
            $table->string('phone_number');
            $table->string('status')->default('pending'); // 'pending', 'sent', 'failed'
            $table->string('provider_message_id')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            // Unique index to ensure we don't send the exact same reminder/confirmation type twice for the same reservation
            $table->unique(['reservation_id', 'type'], 'sms_deliveries_unique_res_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sms_deliveries');
    }
};

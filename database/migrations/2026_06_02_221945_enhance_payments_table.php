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
        Schema::table('payments', function (Blueprint $table) {
            $table->string('idempotency_key')->nullable()->unique();
            $table->string('stripe_payment_intent_id')->nullable()->unique();
            $table->string('stripe_charge_id')->nullable()->unique();
            $table->decimal('total_refunded', 10, 2)->default(0);
            $table->unsignedSmallInteger('refund_count')->default(0);
            $table->timestamp('authorized_at')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->string('failure_code')->nullable();
            $table->text('failure_message')->nullable();
            $table->char('currency', 3)->default('DZD');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'idempotency_key', 'stripe_payment_intent_id', 'stripe_charge_id',
                'total_refunded', 'refund_count', 'authorized_at', 'captured_at',
                'failed_at', 'failure_code', 'failure_message', 'currency'
            ]);
        });
    }
};

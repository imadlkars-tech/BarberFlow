<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('loyalty_transaction_id')->constrained('loyalty_transactions')->cascadeOnDelete();
            $table->unsignedInteger('points_used');
            $table->decimal('discount_amount', 8, 2);
            $table->enum('status', ['pending', 'applied', 'cancelled'])->default('pending');
            $table->timestamps();

            $table->index('user_id');
            $table->index('reservation_id');
            $table->index('status');
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_redemptions');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['earn', 'redeem', 'expire', 'adjust', 'refund']);
            $table->integer('points'); // positive = earn/adjust-up; negative = redeem/expire/adjust-down
            $table->integer('balance_after')->default(0); // snapshot balance after this transaction
            $table->string('description')->nullable();
            $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('expires_at')->nullable(); // only set on 'earn' rows
            $table->timestamps();

            $table->index('user_id');
            $table->index('type');
            $table->index('expires_at');
            $table->index('reservation_id');
            $table->index(['user_id', 'type']);
            $table->index(['user_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_transactions');
    }
};

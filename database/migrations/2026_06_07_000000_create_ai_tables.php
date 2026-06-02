<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // AI Recommendations
        Schema::create('ai_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type');           // barber|service|slot|promotion
            $table->string('entity_type')->nullable(); // App\Models\Barber etc.
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->decimal('score', 5, 4)->default(0);
            $table->json('metadata')->nullable();
            $table->timestamp('shown_at')->nullable();
            $table->timestamp('clicked_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'type']);
            $table->index('expires_at');
        });

        // Customer Segments (RFM)
        Schema::create('customer_segments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('segment')->default('new'); // new|returning|vip|at_risk|churned
            $table->unsignedTinyInteger('recency_score')->default(0);
            $table->unsignedTinyInteger('frequency_score')->default(0);
            $table->unsignedTinyInteger('monetary_score')->default(0);
            $table->unsignedTinyInteger('rfm_score')->default(0);
            $table->timestamp('last_calculated_at')->nullable();
            $table->timestamps();

            $table->index('segment');
        });

        // Prediction Snapshots
        Schema::create('prediction_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // bookings_next_week|peak_hours|revenue_forecast|barber_performance
            $table->foreignId('barber_id')->nullable()->constrained()->cascadeOnDelete();
            $table->json('prediction');
            $table->decimal('confidence', 4, 3)->default(0);
            $table->date('valid_for_date')->nullable();
            $table->timestamp('calculated_at');
            $table->timestamps();

            $table->index(['type', 'barber_id']);
            $table->index('calculated_at');
        });

        // AI Interactions (chat assistant log)
        Schema::create('ai_interactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('session_id')->index();
            $table->string('intent'); // faq|booking_help|loyalty_help|subscription_help
            $table->text('input');
            $table->text('response');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'intent']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_interactions');
        Schema::dropIfExists('prediction_snapshots');
        Schema::dropIfExists('customer_segments');
        Schema::dropIfExists('ai_recommendations');
    }
};

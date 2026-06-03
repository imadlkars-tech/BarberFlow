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
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('logo_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('timezone')->default('UTC');
            $table->string('currency')->default('DZD');
            
            // Stripe Connect
            $table->string('stripe_connect_id')->nullable()->unique();
            $table->string('stripe_connect_status')->nullable();
            $table->boolean('stripe_connect_payouts_enabled')->nullable();
            
            // Limits
            $table->unsignedSmallInteger('max_branches')->nullable();
            $table->unsignedSmallInteger('max_staff')->nullable();
            $table->unsignedInteger('max_bookings_per_month')->nullable();
            
            // Billing
            $table->string('vat_number')->nullable();
            $table->json('billing_address')->nullable();
            $table->json('settings')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};

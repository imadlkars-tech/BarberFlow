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
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->string('causer_type', 100)->default('App\\\\Models\\\\User')->after('organization_id');
            $table->foreignId('causer_id')->nullable()->after('causer_type');
            $table->string('subject_type', 100)->nullable()->after('causer_id');
            $table->foreignId('subject_id')->nullable()->after('subject_type');
            $table->string('event', 100)->nullable()->after('action'); // action is the old one
            $table->text('description')->nullable()->after('event');
            $table->text('user_agent')->nullable()->after('ip_address');
            $table->uuid('request_id')->nullable()->after('user_agent');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropColumn([
                'causer_type', 'causer_id', 'subject_type', 'subject_id',
                'event', 'description', 'user_agent', 'request_id'
            ]);
        });
    }
};

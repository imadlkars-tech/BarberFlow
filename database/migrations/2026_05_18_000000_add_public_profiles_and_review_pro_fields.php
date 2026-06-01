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
        Schema::table('barbers', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique();
            $table->text('specialties')->nullable();
            $table->text('portfolio_images')->nullable();
            $table->string('instagram_url')->nullable();
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->string('photo_url')->nullable();
            $table->text('barber_reply')->nullable();
            $table->timestamp('replied_at')->nullable();
        });

        DB::table('barbers')
            ->join('users', 'barbers.user_id', '=', 'users.id')
            ->select('barbers.id', 'users.name')
            ->orderBy('barbers.id')
            ->get()
            ->each(function ($barber): void {
                $base = Str::slug($barber->name) ?: 'barber-' . $barber->id;
                $slug = $base;
                $suffix = 2;

                while (DB::table('barbers')->where('slug', $slug)->where('id', '!=', $barber->id)->exists()) {
                    $slug = $base . '-' . $suffix++;
                }

                DB::table('barbers')
                    ->where('id', $barber->id)
                    ->update([
                        'slug' => $slug,
                        'specialties' => json_encode(['Fade', 'Beard Trim', 'Classic Cut']),
                        'portfolio_images' => json_encode([
                            'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?auto=format&fit=crop&w=900&q=80',
                            'https://images.unsplash.com/photo-1621605815971-fbc98d665033?auto=format&fit=crop&w=900&q=80',
                            'https://images.unsplash.com/photo-1517832606299-7ae9b720a186?auto=format&fit=crop&w=900&q=80',
                        ]),
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn(['photo_url', 'barber_reply', 'replied_at']);
        });

        Schema::table('barbers', function (Blueprint $table) {
            $table->dropColumn(['slug', 'specialties', 'portfolio_images', 'instagram_url']);
        });
    }
};

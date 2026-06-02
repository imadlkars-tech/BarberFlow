<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Barber;
use App\Models\BarberShop;
use App\Models\Location;
use App\Models\Schedule;
use App\Models\Hairstyle;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed subscription plans
        \App\Models\Plan::updateOrCreate(
            ['slug' => 'free'],
            [
                'name' => 'Free',
                'price' => 0.00,
                'billing_interval' => 'month',
                'description' => 'Limited monthly bookings',
                'features' => [
                    'max_bookings_month' => 5,
                    'chat_access' => false,
                    'advanced_analytics' => false,
                    'ai_recommendations' => false,
                ],
                'stripe_price_id' => 'price_free_placeholder',
            ]
        );

        \App\Models\Plan::updateOrCreate(
            ['slug' => 'pro'],
            [
                'name' => 'Pro',
                'price' => 19.99,
                'billing_interval' => 'month',
                'description' => 'Unlimited bookings, Chat, and Advanced analytics',
                'features' => [
                    'max_bookings_month' => -1,
                    'chat_access' => true,
                    'advanced_analytics' => true,
                    'ai_recommendations' => false,
                ],
                'stripe_price_id' => 'price_pro_placeholder',
            ]
        );

        \App\Models\Plan::updateOrCreate(
            ['slug' => 'premium'],
            [
                'name' => 'Premium',
                'price' => 49.99,
                'billing_interval' => 'month',
                'description' => 'Everything in Pro + AI recommendations + priority support',
                'features' => [
                    'max_bookings_month' => -1,
                    'chat_access' => true,
                    'advanced_analytics' => true,
                    'ai_recommendations' => true,
                ],
                'stripe_price_id' => 'price_premium_placeholder',
            ]
        );

        // 1. Create Admin
        User::updateOrCreate(
            ['email' => 'admin@barberflow.com'],
            [
                'name' => 'Admin BarberFlow',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        // 2. Create Client (Yassine El Mansouri)
        User::updateOrCreate(
            ['email' => 'client@barberflow.com'],
            [
                'name' => 'Yassine El Mansouri',
                'avatar_url' => '/storage/barbers/barber-15.jpg', // Local asset path
                'password' => Hash::make('password'),
                'role' => 'client',
            ]
        );

        // 3. Create Barber (Amine Alaoui)
        $barberUser = User::updateOrCreate(
            ['email' => 'barber@barberflow.com'],
            [
                'name' => 'Amine Alaoui',
                'avatar_url' => '/storage/barbers/barber-20.jpg', // Local asset path
                'password' => Hash::make('password'),
                'role' => 'barber',
            ]
        );

        $barber = Barber::updateOrCreate(
            ['user_id' => $barberUser->id],
            [
                'bio' => 'Barber marocain avec 10 ans d\'experience en fades, barbe et coupes classiques.',
                'experience_years' => 10,
                'slug' => 'amine-alaoui-casablanca',
                'specialties' => ['Fade', 'Beard Trim', 'Classic Cut'],
                'portfolio_images' => [
                    '/storage/portfolio/portfolio-10.jpg', // Local asset path
                    '/storage/portfolio/portfolio-11.jpg', // Local asset path
                    '/storage/portfolio/portfolio-12.jpg', // Local asset path
                ],
            ]
        );

        // 4. Create Location and Shop
        $location = Location::create([
            'address' => 'Boulevard Zerktouni 123, Quartier Maarif',
            'city' => 'Casablanca',
            'state' => 'Casablanca-Settat',
            'zip_code' => '20000',
            'latitude' => 33.573110,
            'longitude' => -7.589843,
        ]);

        BarberShop::updateOrCreate(
            ['barber_id' => $barber->id],
            [
                'location_id' => $location->id,
                'name' => 'Atlas Cuts Maarif',
                'description' => 'Salon moderne pour coupes, fades et barbe au centre de Casablanca.',
                'contact_email' => 'hello@atlascuts.ma',
                'contact_phone' => '+212 6 61 22 33 44',
                'logo_url' => '/storage/shops/shop-5.jpg', // Local asset path
            ]
        );

        // 5. Create Schedules (Monday to Saturday, 9 AM to 6 PM)
        $barber->schedules()->delete();
        for ($i = 1; $i <= 6; $i++) {
            Schedule::create([
                'barber_id' => $barber->id,
                'day_of_week' => $i,
                'start_time' => '09:00:00',
                'end_time' => '18:00:00',
                'is_available' => true,
            ]);
        }
        Schedule::create([
            'barber_id' => $barber->id,
            'day_of_week' => 0,
            'start_time' => '00:00:00',
            'end_time' => '00:00:00',
            'is_available' => false,
        ]);

        // 6. Create Services
        Service::updateOrCreate(
            ['name' => 'Classic Haircut'],
            [
                'description' => 'Precision cut and style.',
                'price' => 70.00,
                'duration_minutes' => 30,
            ]
        );

        Service::updateOrCreate(
            ['name' => 'Beard Trim'],
            [
                'description' => 'Shape and line up.',
                'price' => 40.00,
                'duration_minutes' => 15,
            ]
        );

        Service::updateOrCreate(
            ['name' => 'Full Service'],
            [
                'description' => 'Haircut + Beard + Hot Towel.',
                'price' => 130.00,
                'duration_minutes' => 60,
            ]
        );

        // 7. Call the upgraded ProductionBarberSeeder to populate the full Moroccan ecosystem
        $this->call(ProductionBarberSeeder::class);
    }
}

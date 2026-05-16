<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Barber;
use App\Models\BarberShop;
use App\Models\Location;
use App\Models\Schedule;
use App\Models\Hairstyle;
use App\Models\Service;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create Admin
        User::create([
            'name' => 'System Admin',
            'email' => 'admin@barberflow.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // 2. Create Clients (Users)
        $client = User::create([
            'name' => 'John Doe',
            'email' => 'client@barberflow.com',
            'password' => Hash::make('password'),
            'role' => 'client',
        ]);

        // 3. Create Barber
        $barberUser = User::create([
            'name' => 'Master Barber',
            'email' => 'barber@barberflow.com',
            'password' => Hash::make('password'),
            'role' => 'barber',
        ]);

        $barber = Barber::create([
            'user_id' => $barberUser->id,
            'bio' => '10 years of professional grooming experience.',
            'experience_years' => 10,
            'rating' => 4.9,
        ]);

        // 4. Create Location and Shop
        $location = Location::create([
            'address' => '123 Grooming Ave',
            'city' => 'New York',
            'state' => 'NY',
            'zip_code' => '10001',
            'latitude' => 40.7128,
            'longitude' => -74.0060,
        ]);

        BarberShop::create([
            'barber_id' => $barber->id,
            'location_id' => $location->id,
            'name' => 'Premium Cuts NYC',
            'description' => 'The best fades in the city.',
            'contact_email' => 'hello@premiumcuts.nyc',
            'contact_phone' => '555-0199',
        ]);

        // 5. Create Schedules (Monday to Friday, 9 AM to 6 PM)
        for ($i = 1; $i <= 5; $i++) {
            Schedule::create([
                'barber_id' => $barber->id,
                'day_of_week' => $i,
                'start_time' => '09:00:00',
                'end_time' => '18:00:00',
                'is_available' => true,
            ]);
        }

        // 6. Create Sample Hairstyles
        Hairstyle::create([
            'name' => 'Classic Fade',
            'description' => 'A clean, modern fade.',
            'image_url' => '/images/fade.jpg',
            'face_shapes_suited' => json_encode(['Oval', 'Square', 'Round']),
            'hair_type_suited' => json_encode(['Straight', 'Wavy']),
            'popularity_score' => 100,
            'estimated_price' => 35.00,
        ]);

        Hairstyle::create([
            'name' => 'Pompadour',
            'description' => 'Vintage style with modern flair.',
            'image_url' => '/images/pomp.jpg',
            'face_shapes_suited' => json_encode(['Oval', 'Diamond']),
            'hair_type_suited' => json_encode(['Straight', 'Thick']),
            'popularity_score' => 85,
            'estimated_price' => 45.00,
        ]);

        // 7. Create Services
        Service::create([
            'name' => 'Classic Haircut',
            'description' => 'Precision cut and style.',
            'price' => 25.00,
            'duration_minutes' => 30,
        ]);

        Service::create([
            'name' => 'Beard Trim',
            'description' => 'Shape and line up.',
            'price' => 15.00,
            'duration_minutes' => 15,
        ]);

        Service::create([
            'name' => 'Full Service',
            'description' => 'Haircut + Beard + Hot Towel.',
            'price' => 50.00,
            'duration_minutes' => 60,
        ]);
    }
}

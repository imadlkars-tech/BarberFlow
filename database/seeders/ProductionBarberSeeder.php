<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\BarberShop;
use App\Models\Hairstyle;
use App\Models\Location;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\User;
use App\Models\Review;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;

class ProductionBarberSeeder extends Seeder
{
    private const BARBER_COUNT = 30;
    private const CLIENT_COUNT = 50;

    private const CITIES = [
        'Casablanca' => ['zip' => '20000', 'latitude' => 33.573110, 'longitude' => -7.589843],
        'Rabat' => ['zip' => '10000', 'latitude' => 34.020882, 'longitude' => -6.841650],
        'Marrakech' => ['zip' => '40000', 'latitude' => 31.629472, 'longitude' => -7.981084],
        'Fes' => ['zip' => '30000', 'latitude' => 34.018125, 'longitude' => -5.007845],
        'Tangier' => ['zip' => '90000', 'latitude' => 35.759465, 'longitude' => -5.833954],
        'Agadir' => ['zip' => '80000', 'latitude' => 30.427755, 'longitude' => -9.598107],
        'Meknes' => ['zip' => '50000', 'latitude' => 33.893791, 'longitude' => -5.554715],
        'Oujda' => ['zip' => '60000', 'latitude' => 34.686665, 'longitude' => -1.911389],
        'Tetouan' => ['zip' => '93000', 'latitude' => 35.588900, 'longitude' => -5.362600],
    ];

    private const FIRST_NAMES = [
        'Imad', 'Youssef', 'Hamza', 'Reda', 'Zakaria', 'Anas', 'Mehdi', 'Othmane', 'Ayoub', 'Tariq',
        'Soufiane', 'Bilal', 'Amine', 'Karim', 'Saad', 'Rachid', 'Nabil', 'Hassan', 'Brahim', 'Mustapha',
        'Adnane', 'Yassine', 'Adil', 'Khalid', 'Fouad', 'Omar', 'Salah', 'Jaouad', 'Jalal', 'Mourad'
    ];

    private const LAST_NAMES = [
        'Alaoui', 'Bennani', 'Berrada', 'Cherkaoui', 'El Amrani', 'El Fassi', 'Haddad', 'Idrissi',
        'Kabbaj', 'Lahlou', 'Mansouri', 'Naciri', 'Ouazzani', 'Sabri', 'Tazi', 'Daoudi', 'Chraibi',
        'Filali', 'Jourdani', 'Alami', 'Benjelloun', 'Slaoui', 'Mernissi', 'Guessous', 'Skali',
        'Tahiri', 'Yousfi', 'Ghazali', 'Karimi', 'Sebbar', 'Zouhair'
    ];

    private const SHOP_TEMPLATES = [
        ['name' => 'Barber Shop Atlas', 'city' => 'Casablanca', 'neighborhood' => 'Maarif'],
        ['name' => 'Fade House', 'city' => 'Rabat', 'neighborhood' => 'Agdal'],
        ['name' => 'Classic Cut Studio', 'city' => 'Marrakech', 'neighborhood' => 'Gueliz'],
        ['name' => 'Royal Barber Lounge', 'city' => 'Fes', 'neighborhood' => 'Ville Nouvelle'],
        ['name' => 'Urban Fade Barbershop', 'city' => 'Tangier', 'neighborhood' => 'Malabata'],
        ['name' => 'Barber Shop Atlas', 'city' => 'Agadir', 'neighborhood' => 'Centre Ville'],
        ['name' => 'Fade House', 'city' => 'Meknes', 'neighborhood' => 'Hamria'],
        ['name' => 'Classic Cut Studio', 'city' => 'Oujda', 'neighborhood' => 'Al Qods'],
        ['name' => 'Royal Barber Lounge', 'city' => 'Tetouan', 'neighborhood' => 'Wilaya'],
        ['name' => 'Urban Fade Barbershop', 'city' => 'Casablanca', 'neighborhood' => 'Gauthier'],
        ['name' => 'Barber Shop Atlas', 'city' => 'Rabat', 'neighborhood' => 'Hay Riad'],
        ['name' => 'Fade House', 'city' => 'Marrakech', 'neighborhood' => 'Hivernage'],
        ['name' => 'Classic Cut Studio', 'city' => 'Fes', 'neighborhood' => 'Medina'],
    ];

    private const SPECIALTIES_POOL = [
        'Fade', 'Beard Trim', 'Classic Cut', 'Skin Fade', 'Hair Design', 'Afro Hair Styling'
    ];

    private const BARBER_PHOTOS = [
        'photo-1503951914875-452162b0f3f1', 'photo-1500648767791-00dcc994a43e',
        'photo-1621605815971-fbc98d665033', 'photo-1599351431202-1e0f0137899a',
        'photo-1585747860715-2ba37e788b70', 'photo-1507003211169-0a1dd7228f2d',
        'photo-1506794778202-cad84cf45f1d', 'photo-1492562080023-ab3db95bfbce',
        'photo-1489980508314-941910ded1f4', 'photo-1519085360753-af0119f7cbe7',
        'photo-1501196354995-cbb51c65aaea', 'photo-1513956589380-bad6acb9b9d4',
        'photo-1519345182560-3f2917c472ef', 'photo-1504257404762-b33b73584288',
        'photo-1522075469751-3a6694fb2f61', 'photo-1488161628813-04466f872be2',
        'photo-1539571696357-5a69c17a67c6', 'photo-1552058544-f2b08422138a',
        'photo-1560250097-0b93528c311a', 'photo-1531427186611-ecfd6d936c79',
        'photo-1570295999919-56ceb5ecca61', 'photo-1472099645785-5658abf4ff4e',
        'photo-1542909168-82c3e7fdca5c', 'photo-1527980965255-d3b416303d12',
        'photo-1593702295094-aec22df49002', 'photo-1517832606299-7ae9b720a186',
        'photo-1521590832167-7bcbfaa6381f', 'photo-1522337360788-8b13dee7a37e',
        'photo-1605497746444-ac9dbd34f197', 'photo-1562322140-8baeececf3df',
    ];

    private const PORTFOLIO_PHOTOS = [
        'photo-1512864084360-7c0c4d0a0845', 'photo-1622362730379-4a9917d36a8d',
        'photo-1522337360788-8b13dee7a37e', 'photo-1605497746444-ac9dbd34f197',
        'photo-1562322140-8baeececf3df', 'photo-1582893561942-d61adcb2e534',
        'photo-1607604276583-eef5d076aa5f', 'photo-1599351431202-1e0f0137899a',
        'photo-1621605815971-fbc98d665033', 'photo-1503951914875-452162b0f3f1',
        'photo-1585747860715-2ba37e788b70', 'photo-1517832606299-7ae9b720a186',
    ];

    private const BIO_TEMPLATES = [
        'Master barber in %s with %d years of hands-on experience. Known for clean blends, beard sculpting, and calm premium service.',
        '%s-based grooming specialist with %d years behind the chair. Focused on sharp fades, classic scissor work, and detailed consultations.',
        'Precision barber serving %s clients for %d years. Strong with textured hair, skin fades, hot towel beard rituals, and natural finishes.',
        'Independent barber in %s with %d years of experience. Reliable, detail-driven, and trusted for modern cuts that grow out cleanly.',
    ];

    private const REVIEW_COMMENTS = [
        'Fade parfait, contours très nets et finition irréprochable. Je recommande vivement !',
        'Super accueil, salon magnifique et coiffeur très à l\'écoute.',
        'Excellent service. Ponctuel, professionnel et très soigné.',
        'Meilleur dégradé de la ville, produits de qualité et ambiance conviviale.',
        'Coupe classique très réussie, service de rasage à l\'ancienne au top.',
        'Très sympa, rapide et efficace. Je reviendrai à coup sûr !',
        'Salon propre, coiffeur très habile pour la taille de barbe sculptée.',
        'Un travail de pro, massage serviette chaude relaxant en bonus.',
        'Très bon rapport qualité-prix. Salon moderne et climatisé.',
        'Mon coiffeur attitré depuis des mois, jamais déçu !'
    ];

    private const BARBER_REPLIES = [
        'Merci pour votre confiance ! Au plaisir de vous revoir au salon.',
        'Un plaisir de vous avoir coiffé ! À la prochaine.',
        'Merci beaucoup pour ce retour positif. Ravi que la coupe vous plaise !',
        'Merci pour le commentaire ! À très bientôt pour votre entretien.',
        'Merci ! Toujours un plaisir de vous servir.'
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $password = Hash::make('password');

            // 1. Create client users
            $clients = $this->seedClients($password);

            // 2. Ensure hairstyles exist
            $hairstyles = $this->ensureHairstyles();

            // 3. Create barbers and shops
            $barbers = collect();
            for ($i = 1; $i <= self::BARBER_COUNT; $i++) {
                $barberUser = $this->seedBarberUser($i, $password);
                $barber = $this->seedBarberProfile($barberUser, $i);
                $this->seedBarberShop($barber, $i);
                $this->seedSchedules($barber, $i);
                $barbers->push($barber);
            }

            // 4. Create reservations, payments, and reviews
            $this->seedReservationsAndReviews($clients, $barbers, $hairstyles);

            // 5. Create favorites relationships
            $this->seedFavorites($clients, $barbers);

            Cache::forget('barbers:list:version');
        });
    }

    private function seedClients(string $password): Collection
    {
        $clients = collect();
        for ($i = 1; $i <= self::CLIENT_COUNT; $i++) {
            $firstName = self::FIRST_NAMES[($i + 5) % count(self::FIRST_NAMES)];
            $lastName = self::LAST_NAMES[($i + 7) % count(self::LAST_NAMES)];
            $name = "{$firstName} {$lastName}";

            $avatarUrl = $this->unsplashUrl(self::BARBER_PHOTOS[($i - 1) % count(self::BARBER_PHOTOS)], 300, 300);

            $client = User::withTrashed()->updateOrCreate(
                ['email' => "client{$i}@barberflow.test"],
                [
                    'name' => $name,
                    'avatar_url' => $avatarUrl,
                    'password' => $password,
                    'role' => 'client',
                ]
            );

            if ($client->trashed()) {
                $client->restore();
            }

            $this->attachUserToDefaultOrganization($client, 'client');

            $clients->push($client);
        }

        return $clients;
    }

    private function ensureHairstyles(): Collection
    {
        $hairstyles = [
            [
                'name' => 'Skin Fade',
                'description' => 'Fade progressif avec contour net et finition propre.',
                'image_url' => $this->unsplashUrl(self::PORTFOLIO_PHOTOS[0], 800, 800),
                'face_shapes_suited' => ['Oval', 'Square', 'Round'],
                'hair_type_suited' => ['Straight', 'Wavy', 'Curly'],
                'popularity_score' => 98,
                'estimated_price' => 90.00,
            ],
            [
                'name' => 'Classic Cut',
                'description' => 'Coupe classique aux ciseaux avec coiffage.',
                'image_url' => $this->unsplashUrl(self::PORTFOLIO_PHOTOS[1], 800, 800),
                'face_shapes_suited' => ['Oval', 'Diamond'],
                'hair_type_suited' => ['Straight', 'Thick'],
                'popularity_score' => 86,
                'estimated_price' => 80.00,
            ],
            [
                'name' => 'Haircut and Beard',
                'description' => 'Coupe, barbe tracée et serviette chaude.',
                'image_url' => $this->unsplashUrl(self::PORTFOLIO_PHOTOS[2], 800, 800),
                'face_shapes_suited' => ['Oval', 'Square'],
                'hair_type_suited' => ['Straight', 'Wavy', 'Curly', 'Thick'],
                'popularity_score' => 94,
                'estimated_price' => 130.00,
            ],
            [
                'name' => 'Beard Trim & Sculpture',
                'description' => 'Taille de barbe avec soin à la vapeur et contours au rasoir.',
                'image_url' => $this->unsplashUrl(self::PORTFOLIO_PHOTOS[3], 800, 800),
                'face_shapes_suited' => ['Oval', 'Square', 'Diamond'],
                'hair_type_suited' => ['Curly', 'Thick'],
                'popularity_score' => 91,
                'estimated_price' => 60.00,
            ],
        ];

        foreach ($hairstyles as $style) {
            Hairstyle::updateOrCreate(
                ['name' => $style['name']],
                [
                    'description' => $style['description'],
                    'image_url' => $style['image_url'],
                    'face_shapes_suited' => $style['face_shapes_suited'],
                    'hair_type_suited' => $style['hair_type_suited'],
                    'popularity_score' => $style['popularity_score'],
                    'estimated_price' => $style['estimated_price'],
                ]
            );
        }

        return Hairstyle::query()
            ->whereIn('name', collect($hairstyles)->pluck('name'))
            ->orderBy('id')
            ->get(['id', 'estimated_price']);
    }

    private function seedBarberUser(int $index, string $password): User
    {
        $firstName = self::FIRST_NAMES[$index - 1];
        $lastName = self::LAST_NAMES[$index - 1];
        $name = "{$firstName} {$lastName}";

        $user = User::withTrashed()->updateOrCreate(
            ['email' => "barber{$index}@barberflow.test"],
            [
                'name' => $name,
                'avatar_url' => $this->unsplashUrl(self::BARBER_PHOTOS[($index - 1) % count(self::BARBER_PHOTOS)], 500, 500),
                'password' => $password,
                'role' => 'barber',
            ]
        );

        if ($user->trashed()) {
            $user->restore();
        }

        $this->attachUserToDefaultOrganization($user, 'barber');

        return $user;
    }

    private function seedBarberProfile(User $user, int $index): Barber
    {
        $portfolio = [
            $this->unsplashUrl(self::PORTFOLIO_PHOTOS[($index * 2) % count(self::PORTFOLIO_PHOTOS)], 900, 900),
            $this->unsplashUrl(self::PORTFOLIO_PHOTOS[($index * 2 + 1) % count(self::PORTFOLIO_PHOTOS)], 900, 900),
            $this->unsplashUrl(self::PORTFOLIO_PHOTOS[($index * 2 + 2) % count(self::PORTFOLIO_PHOTOS)], 900, 900),
        ];

        $specialties = collect(self::SPECIALTIES_POOL)
            ->slice(($index - 1) % count(self::SPECIALTIES_POOL))
            ->concat(self::SPECIALTIES_POOL)
            ->take(3)
            ->values()
            ->toArray();

        $experienceYears = max(2, $index % 15 + 2);
        $shopTemplate = self::SHOP_TEMPLATES[($index - 1) % count(self::SHOP_TEMPLATES)];
        $bio = sprintf(
            self::BIO_TEMPLATES[($index - 1) % count(self::BIO_TEMPLATES)],
            $shopTemplate['city'],
            $experienceYears
        );

        $barber = Barber::withTrashed()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'bio' => $bio,
                'experience_years' => $experienceYears,
                'slug' => Str::slug($user->name) . '-' . $index,
                'specialties' => $specialties,
                'portfolio_images' => $portfolio,
            ]
        );

        if ($barber->trashed()) {
            $barber->restore();
        }

        return $barber;
    }

    private function seedBarberShop(Barber $barber, int $index): void
    {
        // Assign one of the 13 shop definitions
        $shopIndex = ($index - 1) % count(self::SHOP_TEMPLATES);
        $template = self::SHOP_TEMPLATES[$shopIndex];

        $city = $template['city'];
        $cityData = self::CITIES[$city];
        $addressNumber = $index * 15 + 12;

        // Apply a slight random offset for lat/long so they are not exactly identical if multiple barbers are in the same shop
        $latOffset = (random_int(-150, 150) / 100000);
        $lngOffset = (random_int(-150, 150) / 100000);

        $locationData = [
            'address' => "Rue {$addressNumber}, Quartier " . $template['neighborhood'],
            'city' => $city,
            'state' => $city . '-Settat',
            'zip_code' => $cityData['zip'],
            'latitude' => $cityData['latitude'] + $latOffset,
            'longitude' => $cityData['longitude'] + $lngOffset,
        ];

        $logoUrl = $this->unsplashUrl(self::PORTFOLIO_PHOTOS[$shopIndex % count(self::PORTFOLIO_PHOTOS)], 800, 600);

        $shop = $barber->barberShop()->with('location')->first();
        if ($shop?->location) {
            $shop->location()->update($locationData);
            $location = $shop->location;
        } else {
            $location = Location::create($locationData);
        }

        BarberShop::updateOrCreate(
            ['barber_id' => $barber->id],
            [
                'location_id' => $location->id,
                'name' => $template['name'] . ' ' . $template['neighborhood'],
                'description' => "Salon moderne et élégant à {$city}. Spécialistes des coiffures masculines, soins de barbe haut de gamme et rituels serviette chaude.",
                'contact_email' => strtolower(str_replace(' ', '', $template['name'])) . "{$index}@barberflow.ma",
                'contact_phone' => '+212 6 ' . random_int(10000000, 99999999),
                'logo_url' => $logoUrl,
            ]
        );
    }

    private function seedSchedules(Barber $barber, int $index): void
    {
        // Delete existing schedules to avoid duplicates
        $barber->schedules()->delete();

        // Varied schedules based on barber index (4 groups)
        $group = $index % 4;

        if ($group === 0) {
            // Group 0: Standard working days, Mon-Sat 09:00-18:00, off on Sundays
            foreach (range(1, 6) as $dayOfWeek) {
                Schedule::create([
                    'barber_id' => $barber->id,
                    'day_of_week' => $dayOfWeek,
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
        } elseif ($group === 1) {
            // Group 1: Working Sundays! Standard working days, Mon-Fri 09:00-18:00, Saturday off, Sunday 10:00-16:00
            foreach (range(1, 5) as $dayOfWeek) {
                Schedule::create([
                    'barber_id' => $barber->id,
                    'day_of_week' => $dayOfWeek,
                    'start_time' => '09:00:00',
                    'end_time' => '18:00:00',
                    'is_available' => true,
                ]);
            }
            Schedule::create([
                'barber_id' => $barber->id,
                'day_of_week' => 6,
                'start_time' => '00:00:00',
                'end_time' => '00:00:00',
                'is_available' => false,
            ]);
            Schedule::create([
                'barber_id' => $barber->id,
                'day_of_week' => 0,
                'start_time' => '10:00:00',
                'end_time' => '16:00:00',
                'is_available' => true,
            ]);
        } elseif ($group === 2) {
            // Group 2: Part-time! Only works Thursday, Friday, Saturday 09:00-18:00
            foreach (range(0, 6) as $dayOfWeek) {
                $isWork = in_array($dayOfWeek, [4, 5, 6]);
                Schedule::create([
                    'barber_id' => $barber->id,
                    'day_of_week' => $dayOfWeek,
                    'start_time' => $isWork ? '09:00:00' : '00:00:00',
                    'end_time' => $isWork ? '18:00:00' : '00:00:00',
                    'is_available' => $isWork,
                ]);
            }
        } else {
            // Group 3: Evening shifts! Mon-Fri 14:00-22:00, Sat-Sun off
            foreach (range(1, 5) as $dayOfWeek) {
                Schedule::create([
                    'barber_id' => $barber->id,
                    'day_of_week' => $dayOfWeek,
                    'start_time' => '14:00:00',
                    'end_time' => '22:00:00',
                    'is_available' => true,
                ]);
            }
            Schedule::create([
                'barber_id' => $barber->id,
                'day_of_week' => 6,
                'start_time' => '00:00:00',
                'end_time' => '00:00:00',
                'is_available' => false,
            ]);
            Schedule::create([
                'barber_id' => $barber->id,
                'day_of_week' => 0,
                'start_time' => '00:00:00',
                'end_time' => '00:00:00',
                'is_available' => false,
            ]);
        }
    }

    private function seedReservationsAndReviews(Collection $clients, Collection $barbers, Collection $hairstyles): void
    {
        echo "Seeding 100 realistic, non-overlapping reservations...\n";

        // Keep track of booked slots to prevent overlapping in the seeder:
        // Key format: barberId_date_hour
        $bookedSlots = [];

        $reservationStatuses = [
            'completed', 'completed', 'completed', 'completed', // 40% completed
            'confirmed', 'confirmed', 'confirmed',             // 30% confirmed
            'pending', 'pending',                              // 20% pending
            'cancelled', 'no_show'                             // 10% other
        ];

        $reservationCount = 100;
        $reservationsSeeded = 0;
        $attempts = 0;

        while ($reservationsSeeded < $reservationCount && $attempts < 1000) {
            $attempts++;
            
            /** @var Barber $barber */
            $barber = $barbers->random();
            $client = $clients->random();
            $hairstyle = $hairstyles->random();

            // Choose a date from 7 days ago to 14 days ahead
            $daysOffset = random_int(-7, 14);
            $date = now()->addDays($daysOffset);
            
            // Skip Sunday if this barber doesn't work Sunday
            $dayOfWeek = $date->dayOfWeek; // 0 (Sunday) to 6 (Saturday)
            $schedule = Schedule::where('barber_id', $barber->id)
                ->where('day_of_week', $dayOfWeek)
                ->where('is_available', true)
                ->first();

            if (!$schedule) {
                continue;
            }

            // Generate a random slot within working hours
            $startHour = Carbon::parse($schedule->start_time)->hour;
            $endHour = Carbon::parse($schedule->end_time)->hour;

            $hour = random_int($startHour, $endHour - 1);
            $minute = random_int(0, 1) === 0 ? '00' : '30';
            
            // Lunch break simulation (12:00-14:00) for standard barbers:
            if ($startHour === 9 && in_array($hour, [12, 13]) && random_int(0, 4) > 0) {
                continue; // Skip seeding normal bookings during lunch breaks to keep it open or simulate off times
            }

            $slotKey = "{$barber->id}_{$date->toDateString()}_{$hour}:{$minute}";

            if (isset($bookedSlots[$slotKey])) {
                continue; // Avoid overlap
            }

            // Calculate end time (30 mins after start time)
            $start = Carbon::parse("{$hour}:{$minute}:00");
            $end = $start->copy()->addMinutes(30);

            $startTimeStr = $start->format('H:i:s');
            $endTimeStr = $end->format('H:i:s');

            $status = $reservationStatuses[array_rand($reservationStatuses)];
            
            // Adjust status based on date (past bookings must be completed, cancelled, or no-show)
            if ($date->isPast()) {
                if (in_array($status, ['pending', 'confirmed'])) {
                    $status = 'completed';
                }
            } else {
                // Future bookings cannot be completed or no-shows
                if (in_array($status, ['completed', 'no_show'])) {
                    $status = random_int(0, 1) === 0 ? 'confirmed' : 'pending';
                }
            }

            // Save reservation
            $reservation = Reservation::create([
                'user_id' => $client->id,
                'barber_id' => $barber->id,
                'hairstyle_id' => $hairstyle->id,
                'reservation_date' => $date->toDateString(),
                'start_time' => $startTimeStr,
                'end_time' => $endTimeStr,
                'status' => $status === 'no_show' ? 'confirmed' : $status,
                'total_price' => $hairstyle->estimated_price,
                'qr_code' => Str::random(48),
            ]);

            // Set no_show columns if applicable
            if ($status === 'no_show') {
                $reservation->forceFill([
                    'no_show_marked_at' => Carbon::parse($date->toDateString() . ' ' . $startTimeStr)->addMinutes(35)
                ])->save();
            }

            // Set payment
            $paymentStatus = in_array($status, ['completed', 'confirmed', 'no_show']) ? 'paid' : ($status === 'cancelled' ? 'refunded' : 'pending');
            Payment::create([
                'reservation_id' => $reservation->id,
                'user_id' => $client->id,
                'amount' => $reservation->total_price,
                'provider' => 'local-card',
                'transaction_id' => 'BF-' . $date->format('Ymd') . '-' . str_pad((string) $reservation->id, 6, '0', STR_PAD_LEFT),
                'status' => $paymentStatus,
            ]);

            $bookedSlots[$slotKey] = true;
            $reservationsSeeded++;

            // Create reviews for completed reservations (aiming for ~60 reviews total)
            if ($status === 'completed' && $reservationsSeeded <= 65) {
                $rating = random_int(0, 9) >= 2 ? (random_int(0, 1) === 0 ? 5 : 4) : 3; // Mostly 4-5 stars, few 3 stars
                $reviewPhoto = $this->unsplashUrl(
                    self::PORTFOLIO_PHOTOS[($reservationsSeeded - 1) % count(self::PORTFOLIO_PHOTOS)],
                    800,
                    800
                );

                $review = Review::create([
                    'user_id' => $client->id,
                    'barber_id' => $barber->id,
                    'reservation_id' => $reservation->id,
                    'rating' => $rating,
                    'comment' => self::REVIEW_COMMENTS[($reservationsSeeded - 1) % count(self::REVIEW_COMMENTS)],
                    'photo_url' => random_int(0, 2) === 0 ? $reviewPhoto : null,
                    'barber_reply' => self::BARBER_REPLIES[($reservationsSeeded - 1) % count(self::BARBER_REPLIES)],
                    'replied_at' => Carbon::parse($date->toDateString())->addDays(random_int(1, 2)),
                ]);
            }
        }

        echo "Seeded {$reservationsSeeded} reservations successfully after {$attempts} attempts.\n";
    }

    private function seedFavorites(Collection $clients, Collection $barbers): void
    {
        foreach ($clients as $client) {
            // Seed 1-3 favorite barbers for each client
            $favoriteBarbers = $barbers->random(random_int(1, 3));
            foreach ($favoriteBarbers as $barber) {
                DB::table('barber_favorites')->insertOrIgnore([
                    'user_id' => $client->id,
                    'barber_id' => $barber->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function unsplashUrl(string $photoId, int $width, int $height): string
    {
        return "https://images.unsplash.com/{$photoId}?auto=format&fit=crop&w={$width}&h={$height}&q=85";
    }

    private function attachUserToDefaultOrganization(User $user, string $role): void
    {
        $organization = Organization::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first() ?: Organization::create([
                'name' => 'Default Organization',
                'slug' => 'default-org',
                'is_active' => true,
            ]);

        $user->organizations()->syncWithoutDetaching([
            $organization->id => ['role' => $role],
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\BarberShop;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ProductionBarberSeeder extends Seeder
{
    private const BARBER_COUNT = 50;
    private const MIN_CLIENT_COUNT = 25;

    private const CITIES = [
        'Casablanca' => ['zip' => '20000', 'latitude' => 33.573110, 'longitude' => -7.589843],
        'Rabat' => ['zip' => '10000', 'latitude' => 34.020882, 'longitude' => -6.841650],
        'Marrakech' => ['zip' => '40000', 'latitude' => 31.629472, 'longitude' => -7.981084],
        'Tanger' => ['zip' => '90000', 'latitude' => 35.759465, 'longitude' => -5.833954],
        'Fes' => ['zip' => '30000', 'latitude' => 34.018125, 'longitude' => -5.007845],
    ];

    private const FIRST_NAMES = [
        'Adam', 'Amine', 'Anas', 'Bilal', 'Driss', 'Hamza', 'Hassan', 'Ilyas', 'Karim', 'Khalid',
        'Mehdi', 'Mohamed', 'Nabil', 'Omar', 'Rachid', 'Reda', 'Samir', 'Soufiane', 'Tariq', 'Yassine',
    ];

    private const LAST_NAMES = [
        'Alaoui', 'Bennani', 'Berrada', 'Cherkaoui', 'El Amrani', 'El Fassi', 'Haddad', 'Idrissi',
        'Kabbaj', 'Lahlou', 'Mansouri', 'Naciri', 'Ouazzani', 'Sabri', 'Tazi',
    ];

    private const SHOP_WORDS = [
        'Signature', 'Urban', 'Royal', 'Atlas', 'Medina', 'Prestige', 'Prime', 'Legacy', 'Fresh', 'Elite',
    ];

    /**
     * Seed a production-like barber marketplace dataset.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $clients = $this->ensureClients();
            $password = Hash::make('password');

            for ($i = 1; $i <= self::BARBER_COUNT; $i++) {
                $barberUser = $this->seedBarberUser($i, $password);
                $barber = $this->seedBarberProfile($barberUser, $i);

                $this->seedBarberShop($barber, $i);
                $this->seedReviews($barber, $clients, $i);
            }

            Cache::forget('barbers:list:version');
        });
    }

    private function ensureClients(): Collection
    {
        $password = Hash::make('password');

        for ($i = 1; $i <= self::MIN_CLIENT_COUNT; $i++) {
            $client = User::withTrashed()->updateOrCreate(
                ['email' => "client{$i}@barberflow.test"],
                [
                    'name' => 'Client ' . self::FIRST_NAMES[($i - 1) % count(self::FIRST_NAMES)],
                    'avatar_url' => $this->avatarUrl($i + 50),
                    'password' => $password,
                    'role' => 'client',
                ]
            );

            if ($client->trashed()) {
                $client->restore();
            }
        }

        return User::query()
            ->where('role', 'client')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get(['id']);
    }

    private function seedBarberUser(int $index, string $password): User
    {
        $name = $this->barberName($index);

        $user = User::withTrashed()->updateOrCreate(
            ['email' => "barber{$index}@barberflow.test"],
            [
                'name' => $name,
                'avatar_url' => $this->avatarUrl(random_int(1, 70)),
                'password' => $password,
                'role' => 'barber',
            ]
        );

        if ($user->trashed()) {
            $user->restore();
        }

        return $user;
    }

    private function seedBarberProfile(User $user, int $index): Barber
    {
        $barber = Barber::withTrashed()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'bio' => fake()->sentence(14),
                'experience_years' => random_int(1, 15),
            ]
        );

        if ($barber->trashed()) {
            $barber->restore();
        }

        return $barber;
    }

    private function seedBarberShop(Barber $barber, int $index): void
    {
        $city = array_rand(self::CITIES);
        $cityData = self::CITIES[$city];
        $addressNumber = random_int(10, 999);

        $shop = $barber->barberShop()->with('location')->first();
        $locationData = [
            'address' => "Street {$addressNumber}",
            'city' => $city,
            'state' => $city,
            'zip_code' => $cityData['zip'],
            'latitude' => $cityData['latitude'] + (random_int(-500, 500) / 100000),
            'longitude' => $cityData['longitude'] + (random_int(-500, 500) / 100000),
        ];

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
                'name' => $this->shopName($index, $city),
                'description' => fake()->sentence(12),
                'contact_email' => "shop{$index}@barberflow.test",
                'contact_phone' => '+212 6 ' . random_int(10000000, 99999999),
                'logo_url' => "https://ui-avatars.com/api/?name=" . urlencode($this->shopName($index, $city)) . '&size=256&background=002030&color=fff',
            ]
        );
    }

    private function seedReviews(Barber $barber, Collection $clients, int $barberIndex): void
    {
        $reviewCount = 2 + (($barberIndex - 1) % 7);
        $ratings = [5, 5, 5, 4, 4, 4, 3];

        for ($i = 0; $i < $reviewCount; $i++) {
            $client = $clients->get(($barberIndex + $i) % $clients->count());

            $barber->reviews()->updateOrCreate(
                [
                    'user_id' => $client->id,
                    'reservation_id' => null,
                ],
                [
                    'rating' => $ratings[array_rand($ratings)],
                    'comment' => fake()->sentence(),
                ]
            );
        }
    }

    private function barberName(int $index): string
    {
        return self::FIRST_NAMES[($index - 1) % count(self::FIRST_NAMES)]
            . ' '
            . self::LAST_NAMES[($index - 1) % count(self::LAST_NAMES)];
    }

    private function shopName(int $index, string $city): string
    {
        return self::SHOP_WORDS[($index - 1) % count(self::SHOP_WORDS)] . " Cuts {$city}";
    }

    private function avatarUrl(int $image): string
    {
        return 'https://i.pravatar.cc/150?img=' . max(1, min(70, $image));
    }
}

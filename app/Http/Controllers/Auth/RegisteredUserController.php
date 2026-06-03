<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Barber;
use App\Models\BarberShop;
use App\Models\Location;
use App\Models\Organization;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Inertia\Inertia;

class RegisteredUserController extends Controller
{
    public function create()
    {
        return Inertia::render('Auth/Register');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:'.User::class,
            'role' => ['required', Rule::in(['client', 'barber'])],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'bio' => ['required_if:role,barber', 'nullable', 'string', 'max:1000'],
            'experience_years' => ['required_if:role,barber', 'nullable', 'integer', 'min:0', 'max:60'],
            'specialties' => ['required_if:role,barber', 'nullable', 'string', 'max:255'],
            'portfolio_image_url' => ['nullable', 'url', 'max:2048'],
            'portfolio_images' => ['nullable', 'array', 'max:6'],
            'portfolio_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'instagram_url' => ['nullable', 'url', 'max:2048'],
            'shop_name' => ['required_if:role,barber', 'nullable', 'string', 'max:255'],
            'shop_description' => ['nullable', 'string', 'max:1000'],
            'contact_phone' => ['required_if:role,barber', 'nullable', 'string', 'max:40'],
            'address' => ['required_if:role,barber', 'nullable', 'string', 'max:255'],
            'city' => ['required_if:role,barber', 'nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'zip_code' => ['nullable', 'string', 'max:40'],
            'latitude' => ['required_if:role,barber', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['required_if:role,barber', 'nullable', 'numeric', 'between:-180,180'],
        ]);

        [$user, $organization] = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => strtolower($validated['email']),
                'role' => $validated['role'],
                'password' => Hash::make($validated['password']),
            ]);

            $organizationName = $validated['role'] === 'barber'
                ? $validated['shop_name']
                : $validated['name'] . ' Organization';

            $organization = Organization::create([
                'name' => $organizationName,
                'slug' => $this->uniqueOrganizationSlug($organizationName),
                'email' => $user->email,
                'phone' => $validated['contact_phone'] ?? null,
                'is_active' => true,
            ]);

            $user->organizations()->attach($organization->id, [
                'role' => 'owner',
            ]);

            if ($validated['role'] === 'barber') {
                $barber = Barber::create([
                    'organization_id' => $organization->id,
                    'user_id' => $user->id,
                    'bio' => $validated['bio'],
                    'experience_years' => (int) $validated['experience_years'],
                    'slug' => $this->uniqueBarberSlug($validated['name']),
                    'specialties' => $this->specialtiesFromInput($validated['specialties'] ?? ''),
                    'portfolio_images' => [],
                    'instagram_url' => $validated['instagram_url'] ?? null,
                ]);

                $barber->update([
                    'portfolio_images' => $this->portfolioImagesFromInput(
                        $validated['portfolio_image_url'] ?? null,
                        request()->file('portfolio_images', []),
                        $barber->id
                    ),
                ]);

                $location = Location::create([
                    'address' => $validated['address'],
                    'city' => $validated['city'],
                    'state' => $validated['state'] ?: $validated['city'],
                    'zip_code' => $validated['zip_code'] ?: '00000',
                    'latitude' => $validated['latitude'],
                    'longitude' => $validated['longitude'],
                ]);

                BarberShop::create([
                    'organization_id' => $organization->id,
                    'barber_id' => $barber->id,
                    'location_id' => $location->id,
                    'name' => $validated['shop_name'],
                    'description' => $validated['shop_description'] ?? null,
                    'contact_email' => $user->email,
                    'contact_phone' => $validated['contact_phone'],
                    'logo_url' => 'https://ui-avatars.com/api/?name=' . urlencode($validated['shop_name']) . '&size=256&background=002030&color=fff',
                ]);

                $this->createDefaultSchedules($barber, $organization->id);
            }

            return [$user, $organization];
        });

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('organization_id', $organization->id);

        $target = $user->redirectPath();

        Log::info('auth.register.success', [
            'user_id' => $user->id,
            'role' => $user->role,
            'redirect_target' => $target,
            'current_route' => $request->route()?->getName(),
            'path' => $request->path(),
        ]);

        return redirect()->to($target);
    }

    private function uniqueBarberSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'barber';
        $slug = $base;
        $suffix = 2;

        while (Barber::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $suffix++;
        }

        return $slug;
    }

    private function uniqueOrganizationSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'organization';
        $slug = $base;
        $suffix = 2;

        while (Organization::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $suffix++;
        }

        return $slug;
    }

    private function specialtiesFromInput(string $specialties): array
    {
        return collect(explode(',', $specialties))
            ->map(fn ($specialty) => trim($specialty))
            ->filter()
            ->take(8)
            ->values()
            ->all() ?: ['Classic Cut'];
    }

    private function portfolioImagesFromInput(?string $url, array $uploads = [], ?int $barberId = null): array
    {
        $images = collect($uploads)
            ->take(6)
            ->map(function ($file) use ($barberId) {
                $path = $file->store('barber-portfolios/' . ($barberId ?: 'pending'), 'public');

                return Storage::disk('public')->url($path);
            })
            ->filter()
            ->values()
            ->all();

        if ($url) {
            array_unshift($images, $url);
        }

        return array_slice($images, 0, 6) ?: [
            'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1621605815971-fbc98d665033?auto=format&fit=crop&w=900&q=80',
        ];
    }

    private function createDefaultSchedules(Barber $barber, int $organizationId): void
    {
        foreach ([1, 2, 3, 4, 5, 6] as $dayOfWeek) {
            Schedule::create([
                'organization_id' => $organizationId,
                'barber_id' => $barber->id,
                'day_of_week' => $dayOfWeek,
                'start_time' => '09:00',
                'end_time' => '18:00',
                'is_available' => true,
            ]);
        }
    }
}

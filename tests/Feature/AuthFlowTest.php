<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_with_session_csrf_token_clears_authenticated_session(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $token = 'valid-token';

        $this->withMiddleware()
            ->withSession(['_token' => $token])
            ->actingAs($client)
            ->post('/logout', ['_token' => $token])
            ->assertRedirect('/');

        $this->assertGuest('web');
    }

    public function test_login_redirects_each_role_to_canonical_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'role' => 'admin',
        ]);
        $barberUser = User::factory()->create([
            'email' => 'barber@example.test',
            'role' => 'barber',
        ]);
        Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Auth flow barber',
            'experience_years' => 4,
        ]);
        $client = User::factory()->create([
            'email' => 'client@example.test',
            'role' => 'client',
        ]);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard', absolute: false));
        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', [
            'email' => $barberUser->email,
            'password' => 'password',
        ])->assertRedirect(route('barber.dashboard', absolute: false));
        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', [
            'email' => $client->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_login_ignores_stale_intended_url(): void
    {
        $client = User::factory()->create([
            'email' => 'fresh-client@example.test',
            'role' => 'client',
        ]);

        $this->withSession(['url.intended' => route('admin.dashboard')])
            ->post('/login', [
                'email' => $client->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_barber_can_register_with_shop_location_and_appear_to_clients(): void
    {
        Storage::fake('public');

        $response = $this->post('/register', [
            'role' => 'barber',
            'name' => 'Youssef Sharp',
            'email' => 'youssef.sharp@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'bio' => 'Fade, beard trim, and premium grooming appointments.',
            'experience_years' => 6,
            'specialties' => 'Fade, Beard Trim, Classic Cut',
            'shop_name' => 'Sharp Flow Studio',
            'shop_description' => 'Modern cuts by appointment.',
            'contact_phone' => '+212600000000',
            'address' => '12 Rue Atlas',
            'city' => 'Casablanca',
            'state' => 'Casablanca-Settat',
            'zip_code' => '20000',
            'latitude' => 33.57311,
            'longitude' => -7.589843,
            'portfolio_images' => [
                $this->fakePngUpload('fade-work.png'),
            ],
        ]);

        $barberUser = User::where('email', 'youssef.sharp@example.test')->firstOrFail();
        $barber = $barberUser->barber()->firstOrFail();

        $response->assertRedirect(route('barber.dashboard', absolute: false));
        $this->assertSame('barber', $barberUser->role);
        $this->assertSame('youssef-sharp', $barber->slug);
        $this->assertSame(['Fade', 'Beard Trim', 'Classic Cut'], $barber->specialties);
        $this->assertCount(1, $barber->fresh()->portfolio_images);
        $this->assertStringContainsString('/storage/barber-portfolios/' . $barber->id, $barber->fresh()->portfolio_images[0]);
        $this->assertSame(6, Schedule::where('barber_id', $barber->id)->count());

        $this->assertDatabaseHas('locations', [
            'city' => 'Casablanca',
            'latitude' => 33.57311,
            'longitude' => -7.589843,
        ]);
        $this->assertDatabaseHas('barber_shops', [
            'barber_id' => $barber->id,
            'name' => 'Sharp Flow Studio',
            'contact_phone' => '+212600000000',
        ]);

        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->get('/barbers?city=Casablanca&latitude=33.573110&longitude=-7.589843')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Booking/BarberList')
                ->where('barbers.data.0.id', $barber->id)
                ->where('barbers.data.0.barber_shop.name', 'Sharp Flow Studio')
                ->where('barbers.data.0.barber_shop.location.city', 'Casablanca')
            );

        $this->actingAs($client)
            ->get($barber->publicProfilePath())
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Booking/PublicBarberProfile')
                ->where('barber.portfolio_images.0', $barber->fresh()->portfolio_images[0])
            );
    }

    public function test_barber_login_returns_to_qr_check_in_intended_url(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $barberUser = User::factory()->create([
            'email' => 'qr-barber@example.test',
            'role' => 'barber',
        ]);
        $barber = Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'QR check-in barber',
            'experience_years' => 4,
        ]);
        $reservation = Reservation::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'pending',
            'total_price' => 25.00,
        ]);

        $checkInUrl = URL::temporarySignedRoute('reservations.qr-check-in', now()->addHour(), [
            'qrCode' => $reservation->qr_code,
        ]);

        $this->get($checkInUrl)
            ->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => $barberUser->email,
            'password' => 'password',
        ])->assertRedirect(url("/barber/check-in/{$reservation->qr_code}"));
    }

    private function fakePngUpload(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'barberflow-test-image-');
        file_put_contents($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII='
        ));

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    public function test_qr_gateway_redirects_logged_in_assigned_barber_to_check_in(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Assigned QR barber',
            'experience_years' => 3,
        ]);
        $reservation = Reservation::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'pending',
            'total_price' => 25.00,
        ]);

        $checkInUrl = URL::temporarySignedRoute('reservations.qr-check-in', now()->addHour(), [
            'qrCode' => $reservation->qr_code,
        ]);

        $this->actingAs($barberUser)
            ->get($checkInUrl)
            ->assertRedirect("/barber/check-in/{$reservation->qr_code}");
    }

    public function test_role_redirect_route_uses_authenticated_user_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('role.redirect', absolute: false))
            ->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_authenticated_guest_route_redirects_once_to_role_redirect(): void
    {
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->get('/login')
            ->assertRedirect('/role.redirect');

        $this->actingAs($client)
            ->get('/role.redirect')
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_invalid_role_cannot_self_redirect_loop(): void
    {
        $user = User::factory()->create(['role' => 'manager']);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertForbidden();

        $this->actingAs($user)
            ->get('/role.redirect')
            ->assertForbidden();
    }
}

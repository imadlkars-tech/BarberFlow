<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

class RouteAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_core_web_routes_are_reachable_for_their_roles(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $admin = User::factory()->create(['role' => 'admin']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = $this->createBarber($barberUser);
        $reservation = $this->createReservation($client, $barber);

        $this->get('/login')->assertOk();

        $this->actingAs($client)->get('/dashboard')->assertOk();
        $this->actingAs($client)->get('/reservations')->assertOk();
        $this->actingAs($client)->get("/reservations/{$reservation->id}")->assertOk();
        $this->actingAs($client)->get('/payment/cancel')->assertRedirect(route('dashboard'));
        $this->actingAs($client)
            ->withSession(['reservation_id' => $reservation->id])
            ->get('/payment/success')
            ->assertOk();

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/barbers')->assertOk();
        $this->actingAs($admin)->get('/admin/reservations')->assertOk();

        $this->actingAs($barberUser)->get('/barber/dashboard')->assertOk();
        $this->actingAs($barberUser)->get('/barber/schedule')->assertOk();
        $this->actingAs($barberUser)->get('/barber/reservations')->assertOk();
        $this->actingAs($barberUser)->get('/barber/calendar')->assertOk();
    }

    public function test_checkout_route_renders_without_external_payment_gateway_call(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $barber = $this->createBarber(User::factory()->create(['role' => 'barber']));
        $reservation = $this->createReservation($client, $barber);

        $this->mock(PaymentService::class, function ($mock) {
            $mock->shouldReceive('createOrRetrievePaymentIntent')
                ->once()
                ->andReturn([
                    'client_secret' => 'pi_test_secret',
                    'payment_intent_id' => 'pi_test',
                ]);
        });

        $this->actingAs($client)
            ->get("/checkout/{$reservation->id}")
            ->assertOk();
    }

    public function test_named_routes_do_not_have_duplicates(): void
    {
        $names = collect(app('router')->getRoutes()->getRoutesByName())->keys();

        $this->assertSame($names->count(), $names->unique()->count());
    }

    private function createBarber(User $user): Barber
    {
        $barber = Barber::create([
            'user_id' => $user->id,
            'bio' => 'Production test barber',
            'experience_years' => 5,
        ]);

        Schedule::create([
            'barber_id' => $barber->id,
            'day_of_week' => Carbon::parse('2026-05-18')->dayOfWeek,
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'is_available' => true,
        ]);

        return $barber;
    }

    private function createReservation(User $client, Barber $barber): Reservation
    {
        return Reservation::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'pending',
            'total_price' => 42.50,
        ]);
    }
}

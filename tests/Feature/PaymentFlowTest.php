<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_payment_success_and_cancel_routes_work(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $reservation = $this->createReservation($client);

        $this->actingAs($client)
            ->withSession(['reservation_id' => $reservation->id])
            ->get('/payment/success')
            ->assertOk();

        $this->actingAs($client)
            ->get('/payment/cancel')
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', 'Payment cancelled.');
    }

    public function test_checkout_route_uses_reservation_total_amount(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $reservation = $this->createReservation($client, totalPrice: 79.95);

        $this->mock(PaymentService::class, function ($mock) use ($reservation) {
            $mock->shouldReceive('createOrRetrievePaymentIntent')
                ->once()
                ->withArgs(fn (Reservation $given) => $given->is($reservation) && (float) $given->total_price === 79.95)
                ->andReturn([
                    'client_secret' => 'pi_test_secret',
                    'payment_intent_id' => 'pi_test',
                ]);
        });

        $this->actingAs($client)
            ->post("/checkout/{$reservation->id}")
            ->assertOk();
    }

    public function test_payment_webhook_success_marks_payment_and_reservation_confirmed(): void
    {
        config(['services.stripe.secret' => 'sk_test_local']);

        $client = User::factory()->create(['role' => 'client']);
        $reservation = $this->createReservation($client, totalPrice: 55.25);

        Payment::create([
            'reservation_id' => $reservation->id,
            'user_id' => $client->id,
            'amount' => 55.25,
            'provider' => 'stripe',
            'transaction_id' => 'pi_paid_test',
            'status' => 'pending',
        ]);

        app(PaymentService::class)->handlePaymentSucceeded('evt_test', 'pi_paid_test');

        $this->assertDatabaseHas('payments', [
            'reservation_id' => $reservation->id,
            'amount' => 55.25,
            'status' => 'completed',
        ]);
        $this->assertSame('confirmed', $reservation->fresh()->status);
    }

    private function createReservation(User $client, float $totalPrice = 42.50): Reservation
    {
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Production test barber',
            'experience_years' => 5,
        ]);

        return Reservation::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'pending',
            'total_price' => $totalPrice,
        ]);
    }
}

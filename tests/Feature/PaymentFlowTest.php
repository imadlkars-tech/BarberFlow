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

    public function test_checkout_route_renders_without_creating_remote_payment_intent(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $reservation = $this->createReservation($client, totalPrice: 79.95);

        $this->mock(PaymentService::class, function ($mock) use ($reservation) {
            $mock->shouldReceive('createOrRetrievePaymentIntent')
                ->never();
        });

        $this->actingAs($client)
            ->post("/checkout/{$reservation->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Payment/Checkout')
                ->where('reservation.id', $reservation->id)
                ->where('reservation.total_price', '79.95')
                ->where('paymentCurrency', 'MAD')
            );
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

    public function test_optional_checkout_session_endpoint_does_not_break_without_stripe_secret(): void
    {
        config(['services.stripe.secret' => null]);

        $client = User::factory()->create(['role' => 'client']);
        $reservation = $this->createReservation($client);

        $this->actingAs($client)
            ->postJson('/payments/checkout', ['reservation_id' => $reservation->id])
            ->assertStatus(503)
            ->assertJsonPath('message', 'Stripe API secret key is not configured.');

        $this->assertSame('pending', $reservation->fresh()->status);
    }

    public function test_card_payment_intent_endpoint_returns_client_secret(): void
    {
        config(['services.stripe.secret' => 'sk_test_local']);

        $client = User::factory()->create(['role' => 'client']);
        $reservation = $this->createReservation($client);

        $this->mock(PaymentService::class, function ($mock) use ($reservation) {
            $mock->shouldReceive('createOrRetrievePaymentIntent')
                ->once()
                ->withArgs(fn ($argument) => $argument->is($reservation))
                ->andReturn([
                    'client_secret' => 'pi_card_test_secret_123',
                    'payment_intent_id' => 'pi_card_test',
                ]);
        });

        $this->actingAs($client)
            ->postJson('/payments/intent', ['reservation_id' => $reservation->id])
            ->assertOk()
            ->assertJsonPath('payment.client_secret', 'pi_card_test_secret_123')
            ->assertJsonPath('payment.payment_intent_id', 'pi_card_test');
    }

    public function test_card_payment_verify_endpoint_uses_stripe_sync(): void
    {
        config(['services.stripe.secret' => 'sk_test_local']);

        $client = User::factory()->create(['role' => 'client']);
        $reservation = $this->createReservation($client);

        $this->mock(PaymentService::class, function ($mock) use ($reservation) {
            $mock->shouldReceive('syncPaidPaymentIntent')
                ->once()
                ->withArgs(fn ($paymentIntentId, $argument) => $paymentIntentId === 'pi_card_paid' && $argument->is($reservation))
                ->andReturn(true);
        });

        $this->actingAs($client)
            ->postJson('/payments/intent/verify', [
                'reservation_id' => $reservation->id,
                'payment_intent_id' => 'pi_card_paid',
            ])
            ->assertOk()
            ->assertJsonPath('paid', true)
            ->assertJsonPath('reservation_id', $reservation->id);
    }

    public function test_local_card_confirmation_marks_reservation_paid_without_stripe_keys(): void
    {
        config(['services.stripe.secret' => 'sk_test_placeholder']);

        $client = User::factory()->create(['role' => 'client']);
        $reservation = $this->createReservation($client);

        $this->actingAs($client)
            ->postJson('/payments/local-card', [
                'reservation_id' => $reservation->id,
                'cardholder_name' => 'Client Test',
                'card_number' => '4242 4242 4242 4242',
                'expiry' => '12/34',
                'cvc' => '123',
            ])
            ->assertOk()
            ->assertJsonPath('paid', true)
            ->assertJsonPath('reservation_id', $reservation->id);

        $this->assertDatabaseHas('payments', [
            'reservation_id' => $reservation->id,
            'provider' => 'local_card',
            'status' => 'completed',
        ]);
        $this->assertSame('confirmed', $reservation->fresh()->status);
    }

    public function test_paid_reservation_cannot_open_checkout_session_again(): void
    {
        config(['services.stripe.secret' => null]);

        $client = User::factory()->create(['role' => 'client']);
        $reservation = $this->createReservation($client);

        Payment::create([
            'reservation_id' => $reservation->id,
            'user_id' => $client->id,
            'amount' => 42.50,
            'provider' => 'stripe_checkout',
            'transaction_id' => 'cs_paid_existing',
            'status' => 'paid',
        ]);

        $this->actingAs($client)
            ->postJson('/payments/checkout', ['reservation_id' => $reservation->id])
            ->assertStatus(409)
            ->assertJsonPath('message', 'This reservation has already been paid.');
    }

    public function test_checkout_session_completed_marks_payment_paid(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $reservation = $this->createReservation($client, totalPrice: 61.00);

        Payment::create([
            'reservation_id' => $reservation->id,
            'user_id' => $client->id,
            'amount' => 61.00,
            'provider' => 'stripe_checkout',
            'transaction_id' => 'cs_test_paid',
            'status' => 'pending',
        ]);

        app(PaymentService::class)->handleCheckoutSessionCompleted('evt_checkout_test', 'cs_test_paid');

        $this->assertDatabaseHas('payments', [
            'reservation_id' => $reservation->id,
            'status' => 'paid',
        ]);
        $this->assertSame('confirmed', $reservation->fresh()->status);
    }

    public function test_checkout_session_webhook_does_not_reopen_cancelled_reservation(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $reservation = $this->createReservation($client, totalPrice: 61.00, status: 'cancelled');

        Payment::create([
            'reservation_id' => $reservation->id,
            'user_id' => $client->id,
            'amount' => 61.00,
            'provider' => 'stripe_checkout',
            'transaction_id' => 'cs_test_cancelled',
            'status' => 'pending',
        ]);

        app(PaymentService::class)->handleCheckoutSessionCompleted('evt_checkout_cancelled', 'cs_test_cancelled');

        $this->assertDatabaseHas('payments', [
            'transaction_id' => 'cs_test_cancelled',
            'status' => 'paid',
        ]);
        $this->assertSame('cancelled', $reservation->fresh()->status);
    }

    public function test_checkout_session_completed_is_idempotent_for_notifications(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $reservation = $this->createReservation($client, totalPrice: 61.00);

        Payment::create([
            'reservation_id' => $reservation->id,
            'user_id' => $client->id,
            'amount' => 61.00,
            'provider' => 'stripe_checkout',
            'transaction_id' => 'cs_test_idempotent',
            'status' => 'pending',
        ]);

        app(PaymentService::class)->handleCheckoutSessionCompleted('evt_checkout_one', 'cs_test_idempotent');
        app(PaymentService::class)->handleCheckoutSessionCompleted('evt_checkout_two', 'cs_test_idempotent');

        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('payments', [
            'transaction_id' => 'cs_test_idempotent',
            'status' => 'paid',
        ]);
    }

    public function test_webhook_rejects_missing_signature_configuration(): void
    {
        config(['services.stripe.webhook_secret' => null]);

        $this->post('/payments/webhook', ['id' => 'evt_missing_signature'])
            ->assertStatus(400);
    }

    public function test_refund_webhook_handler_marks_payment_refunded(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $reservation = $this->createReservation($client, totalPrice: 61.00);

        Payment::create([
            'reservation_id' => $reservation->id,
            'user_id' => $client->id,
            'amount' => 61.00,
            'provider' => 'stripe',
            'transaction_id' => 'pi_refunded_test',
            'status' => 'paid',
        ]);

        app(PaymentService::class)->handlePaymentRefunded('evt_refund_test', 'pi_refunded_test');

        $this->assertDatabaseHas('payments', [
            'transaction_id' => 'pi_refunded_test',
            'status' => 'refunded',
        ]);
    }

    private function createReservation(User $client, float $totalPrice = 42.50, string $status = 'pending'): Reservation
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
            'status' => $status,
            'total_price' => $totalPrice,
        ]);
    }
}

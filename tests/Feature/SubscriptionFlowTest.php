<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Reservation;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SubscriptionFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed basic plans for testing
        Plan::create([
            'name' => 'Free',
            'slug' => 'free',
            'price' => 0.00,
            'features' => [
                'max_bookings_month' => 2,
                'chat_access' => false,
                'advanced_analytics' => false,
                'ai_recommendations' => false,
            ],
            'stripe_price_id' => 'price_free_placeholder',
        ]);

        Plan::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price' => 19.99,
            'features' => [
                'max_bookings_month' => -1,
                'chat_access' => true,
                'advanced_analytics' => true,
                'ai_recommendations' => false,
            ],
            'stripe_price_id' => 'price_pro_placeholder',
        ]);

        Plan::create([
            'name' => 'Premium',
            'slug' => 'premium',
            'price' => 49.99,
            'features' => [
                'max_bookings_month' => -1,
                'chat_access' => true,
                'advanced_analytics' => true,
                'ai_recommendations' => true,
            ],
            'stripe_price_id' => 'price_premium_placeholder',
        ]);
    }

    public function test_plans_page_renders_with_available_plans()
    {
        $client = User::factory()->create(['role' => 'client']);

        $response = $this->actingAs($client)->get('/plans');

        $response->assertOk();
    }

    public function test_client_can_subscribe_to_pro_plan_using_mock_fallback()
    {
        $client = User::factory()->create(['role' => 'client']);
        $proPlan = Plan::where('slug', 'pro')->first();

        $response = $this->actingAs($client)->post('/subscribe', [
            'plan_id' => $proPlan->id,
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $client->id,
            'plan_id' => $proPlan->id,
            'stripe_status' => 'active',
        ]);

        $this->assertDatabaseHas('invoices', [
            'user_id' => $client->id,
            'amount' => 19.99,
            'status' => 'paid',
        ]);
    }

    public function test_subscription_webhook_syncs_stripe_events()
    {
        $client = User::factory()->create(['email' => 'webhook-client@barberflow.com', 'role' => 'client']);
        $proPlan = Plan::where('slug', 'pro')->first();

        // 1. customer.subscription.created event
        $payload = [
            'type' => 'customer.subscription.created',
            'data' => [
                'object' => [
                    'id' => 'sub_stripe_12345',
                    'customer_email' => 'webhook-client@barberflow.com',
                    'status' => 'active',
                    'cancel_at_period_end' => false,
                    'current_period_start' => time(),
                    'current_period_end' => time() + 30 * 86400,
                    'items' => [
                        'data' => [
                            [
                                'price' => [
                                    'id' => 'price_pro_placeholder',
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $response = $this->postJson(route('subscription.webhook'), $payload);
        $response->assertOk()->assertJson(['status' => 'received']);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $client->id,
            'plan_id' => $proPlan->id,
            'stripe_subscription_id' => 'sub_stripe_12345',
            'stripe_status' => 'active',
        ]);

        // 2. invoice.payment_succeeded event
        $invoicePayload = [
            'type' => 'invoice.payment_succeeded',
            'data' => [
                'object' => [
                    'id' => 'in_stripe_98765',
                    'subscription' => 'sub_stripe_12345',
                    'number' => 'INV-2026-0001',
                    'amount_paid' => 1999, // In cents
                    'hosted_invoice_url' => 'https://stripe.com/invoice/pdf',
                ]
            ]
        ];

        $response = $this->postJson(route('subscription.webhook'), $invoicePayload);
        $response->assertOk();

        $this->assertDatabaseHas('invoices', [
            'user_id' => $client->id,
            'stripe_invoice_id' => 'in_stripe_98765',
            'amount' => 19.99,
            'status' => 'paid',
            'pdf_url' => 'https://stripe.com/invoice/pdf',
        ]);
    }

    public function test_client_can_cancel_and_resume_active_subscription()
    {
        $client = User::factory()->create(['role' => 'client']);
        $proPlan = Plan::where('slug', 'pro')->first();

        // Initiate subscription
        $this->actingAs($client)->post('/subscribe', [
            'plan_id' => $proPlan->id,
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $client->id,
            'plan_id' => $proPlan->id,
            'stripe_status' => 'active',
        ]);

        // Cancel subscription
        $response = $this->actingAs($client)->post('/subscription/cancel');
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $client->id,
            'stripe_status' => 'cancelled',
        ]);

        // Resume subscription
        $response = $this->actingAs($client)->post('/subscription/resume');
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $client->id,
            'stripe_status' => 'active',
        ]);
    }

    public function test_booking_limit_is_enforced_on_free_tier()
    {
        $client = User::factory()->create(['role' => 'client']);
        
        // Free plan has a limit of 2 bookings.
        // Let's create 2 bookings in this month.
        Reservation::create([
            'user_id' => $client->id,
            'barber_id' => 1,
            'reservation_date' => Carbon::now()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status' => 'confirmed',
            'total_price' => 50.00,
            'created_at' => Carbon::now(),
        ]);
        
        Reservation::create([
            'user_id' => $client->id,
            'barber_id' => 1,
            'reservation_date' => Carbon::now()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
            'total_price' => 50.00,
            'created_at' => Carbon::now(),
        ]);

        // Attempting to visit or send request to book endpoint should trigger middleware limit redirect
        $response = $this->actingAs($client)->post('/book', [
            'barber_id' => 1,
            'services' => [1],
            'reservation_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '10:00',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('monthly booking limit', session('error'));
    }

    public function test_feature_gating_middleware_blocks_free_tier_from_pro_features()
    {
        $client = User::factory()->create(['role' => 'client']);

        // Chat conversation access requires pro or premium. Free should get redirected
        $response = $this->actingAs($client)->get('/chat/conversations');

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Upgrade your subscription plan', session('error'));
    }
}

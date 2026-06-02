<?php

namespace Tests\Feature;

use App\Models\AiRecommendation;
use App\Models\Barber;
use App\Models\Plan;
use App\Models\Reservation;
use App\Models\User;
use App\Services\AIRecommendationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AIRecommendationTest extends TestCase
{
    use RefreshDatabase;

    private User $client;
    private Plan $premiumPlan;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed basic plans for testing
        $this->premiumPlan = Plan::create([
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

        $this->client = User::factory()->create(['role' => 'client']);
        
        // Subscribe client to Premium
        $this->client->subscriptions()->create([
            'plan_id' => $this->premiumPlan->id,
            'stripe_subscription_id' => 'sub_stripe_test',
            'stripe_status' => 'active',
        ]);
    }

    public function test_client_gets_personalized_barber_recommendations()
    {
        // Create some barbers and reservations to base recommendations on
        $barberUser = User::factory()->create(['role' => 'barber', 'name' => 'John Doe']);
        $barber = Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Top talent barber',
            'experience_years' => 7,
        ]);

        $response = $this->actingAs($this->client)->get('/ai/recommendations');

        $response->assertOk();

        // Verify recommendations got stored in database
        $this->assertDatabaseHas('ai_recommendations', [
            'user_id' => $this->client->id,
            'type' => 'barber',
            'entity_id' => $barber->id,
        ]);
    }

    public function test_recommendation_scores_are_calculated_correctly()
    {
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Experienced barber',
            'experience_years' => 5,
        ]);

        $service = app(AIRecommendationService::class);
        $recs = $service->generateForUser($this->client);

        $barberRec = $recs->firstWhere('type', 'barber');
        $this->assertNotNull($barberRec);
        $this->assertGreaterThanOrEqual(0.0, $barberRec['score']);
        $this->assertLessThanOrEqual(1.0, $barberRec['score']);
    }

    public function test_slot_suggestions_avoid_booked_times()
    {
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Experienced barber',
            'experience_years' => 5,
        ]);

        // Create booking at 10am tomorrow
        $tomorrow = now()->addDay();
        if ($tomorrow->isWeekend()) {
            $tomorrow = $tomorrow->addDays(2);
        }

        Reservation::create([
            'user_id' => $this->client->id,
            'barber_id' => $barber->id,
            'reservation_date' => $tomorrow->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
            'total_price' => 25.00,
        ]);

        $response = $this->actingAs($this->client)->getJson('/ai/slots?barber_id=' . $barber->id . '&preferred_time=10:00');

        $response->assertOk();
        $slots = $response->json('slots');

        // The exact conflicted slot tomorrow should not be present
        foreach ($slots as $slot) {
            if ($slot['date'] === $tomorrow->toDateString() && $slot['time'] === '10:00') {
                $this->fail('Slot recommendation returned a booked slot.');
            }
        }
    }

    public function test_click_tracking_updates_clicked_at()
    {
        $rec = AiRecommendation::create([
            'user_id' => $this->client->id,
            'type' => 'barber',
            'score' => 0.85,
        ]);

        $this->assertNull($rec->clicked_at);

        $service = app(AIRecommendationService::class);
        $service->trackClick($rec);

        $this->assertNotNull($rec->fresh()->clicked_at);
    }

    public function test_non_clients_cannot_access_recommendations()
    {
        $barberUser = User::factory()->create(['role' => 'barber']);
        $response = $this->actingAs($barberUser)->get('/ai/recommendations');
        $response->assertRedirect(); // Role redirect/auth block
    }

    public function test_subscription_gate_enforced_on_ai_routes()
    {
        // Create free user
        $freeClient = User::factory()->create(['role' => 'client']);
        
        $response = $this->actingAs($freeClient)->get('/ai/recommendations');
        
        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Upgrade your subscription plan', session('error'));
    }
}

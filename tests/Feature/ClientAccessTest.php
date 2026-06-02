<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClientAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_access_client_dashboard_and_navigation_routes(): void
    {
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)->get('/dashboard')->assertOk();
        $this->actingAs($client)->get('/barbers')->assertOk();
        $this->actingAs($client)->get('/reservations')->assertOk();
        $this->actingAs($client)->get('/favorites')->assertOk();
        $this->actingAs($client)->get('/services')->assertOk();
        $this->actingAs($client)->getJson('/api/notifications')->assertOk()->assertJsonStructure([
            'notifications',
            'unreadCount',
        ]);
    }

    public function test_client_is_redirected_once_from_protected_admin_and_barber_areas(): void
    {
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)->get('/admin/dashboard')->assertRedirect('/dashboard');
        $this->actingAs($client)->get('/barber/dashboard')->assertRedirect('/dashboard');
    }

    public function test_non_clients_cannot_open_client_booking_area(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $barberUser = User::factory()->create(['role' => 'barber']);

        $this->actingAs($admin)->get('/barbers')->assertRedirect('/admin/dashboard');
        $this->actingAs($admin)->get('/services')->assertRedirect('/admin/dashboard');
        $this->actingAs($barberUser)->get('/barbers')->assertRedirect('/barber/dashboard');
        $this->actingAs($barberUser)->get('/services')->assertRedirect('/barber/dashboard');
    }

    public function test_ai_suggestion_has_safe_fallback_when_services_are_empty(): void
    {
        $client = User::factory()->create(['role' => 'client']);

        $premiumPlan = \App\Models\Plan::create([
            'name' => 'Premium',
            'slug' => 'premium',
            'price' => 49.99,
            'features' => ['ai_recommendations' => true, 'max_bookings_month' => -1],
        ]);

        \App\Models\Subscription::create([
            'user_id' => $client->id,
            'plan_id' => $premiumPlan->id,
            'stripe_status' => 'active',
            'ends_at' => null,
        ]);

        $this->actingAs($client)
            ->postJson('/ai/suggest', ['preference' => 'clean fade'])
            ->assertOk()
            ->assertJsonPath('suggestion.name', 'Classic Haircut');
    }

    public function test_ai_suggestion_requires_authenticated_client(): void
    {
        $this->postJson('/ai/suggest', ['preference' => 'clean fade'])
            ->assertUnauthorized();
    }

    public function test_ai_suggestion_accepts_authenticated_csrf_session_request(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $token = 'csrf-test-token';

        $premiumPlan = \App\Models\Plan::create([
            'name' => 'Premium',
            'slug' => 'premium',
            'price' => 49.99,
            'features' => ['ai_recommendations' => true, 'max_bookings_month' => -1],
        ]);

        \App\Models\Subscription::create([
            'user_id' => $client->id,
            'plan_id' => $premiumPlan->id,
            'stripe_status' => 'active',
            'ends_at' => null,
        ]);

        $this->withMiddleware()
            ->withSession(['_token' => $token])
            ->actingAs($client)
            ->post('/ai/suggest', [
                '_token' => $token,
                'preference' => 'clean fade',
            ])
            ->assertOk()
            ->assertJsonPath('suggestion.name', 'Classic Haircut');
    }

    public function test_barber_listing_exposes_review_average_for_rating_cards(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Highly reviewed barber',
            'experience_years' => 5,
        ]);

        Review::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'rating' => 4,
        ]);
        Review::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'rating' => 5,
        ]);

        $this->actingAs($client)
            ->get('/barbers')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Booking/BarberList')
                ->where('barbers.data.0.reviews_avg_rating', 4.5)
                ->where('barbers.data.0.reviews_count', 2));
    }
}

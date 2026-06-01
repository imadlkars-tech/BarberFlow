<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_admin_analytics_pro_endpoint_returns_extended_metrics(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $client = User::factory()->create(['role' => 'client']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Analytics test barber',
            'experience_years' => 6,
        ]);

        $reservation = Reservation::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'pending',
            'total_price' => 80,
        ]);

        Payment::create([
            'reservation_id' => $reservation->id,
            'user_id' => $client->id,
            'amount' => 80,
            'provider' => 'stripe_checkout',
            'transaction_id' => 'cs_analytics',
            'status' => 'paid',
        ]);

        Review::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'reservation_id' => $reservation->id,
            'rating' => 5,
            'comment' => 'Excellent.',
        ]);

        $this->actingAs($admin)
            ->getJson('/admin/analytics/pro')
            ->assertOk()
            ->assertJsonStructure([
                'revenue' => ['last_7_days', 'last_30_days'],
                'bookings_by_status',
                'bookings_by_city',
                'top_barbers',
                'rating_trends',
            ])
            ->assertJsonPath('revenue.last_30_days', 80);
    }

    public function test_admin_analytics_summary_counts_paid_checkout_revenue(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $client = User::factory()->create(['role' => 'client']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Analytics summary barber',
            'experience_years' => 6,
        ]);

        $reservation = Reservation::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
            'total_price' => 90,
        ]);

        Payment::create([
            'reservation_id' => $reservation->id,
            'user_id' => $client->id,
            'amount' => 90,
            'provider' => 'stripe_checkout',
            'transaction_id' => 'cs_summary_paid',
            'status' => 'paid',
        ]);

        $this->actingAs($admin)
            ->getJson('/admin/analytics/summary')
            ->assertOk()
            ->assertJsonPath('revenue.total', 90);
    }
}

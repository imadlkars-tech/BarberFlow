<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\CustomerSegment;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Services\CustomerSegmentationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerSegmentationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Barber $barber;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        
        $barberUser = User::factory()->create(['role' => 'barber']);
        $this->barber = Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Top talent barber',
            'experience_years' => 5,
        ]);
    }

    public function test_new_user_classified_as_new()
    {
        $user = User::factory()->create(['role' => 'client']);
        $service = app(CustomerSegmentationService::class);
        $segment = $service->recalculateForUser($user);

        $this->assertEquals('new', $segment->segment);
    }

    public function test_frequent_booker_classified_as_returning()
    {
        $user = User::factory()->create(['role' => 'client']);
        
        // Create 2 completed bookings in past 10 days
        Reservation::create([
            'user_id' => $user->id,
            'barber_id' => $this->barber->id,
            'reservation_date' => now()->subDays(10)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'completed',
            'total_price' => 25.00,
        ]);

        Reservation::create([
            'user_id' => $user->id,
            'barber_id' => $this->barber->id,
            'reservation_date' => now()->subDays(5)->toDateString(),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'completed',
            'total_price' => 25.00,
        ]);

        $service = app(CustomerSegmentationService::class);
        $segment = $service->recalculateForUser($user);

        $this->assertEquals('returning', $segment->segment);
    }

    public function test_gold_loyalty_tier_user_classified_as_vip()
    {
        $user = User::factory()->create(['role' => 'client']);
        
        // Setup loyalty relation
        $user->loyaltyPoints()->create([
            'points' => 500,
            'total_earned' => 1000,
            'tier' => 'gold',
        ]);

        $service = app(CustomerSegmentationService::class);
        $segment = $service->recalculateForUser($user);

        $this->assertEquals('vip', $segment->segment);
    }

    public function test_inactive_90_day_user_classified_as_at_risk()
    {
        $user = User::factory()->create(['role' => 'client']);
        
        Reservation::create([
            'user_id' => $user->id,
            'barber_id' => $this->barber->id,
            'reservation_date' => now()->subDays(90)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'completed',
            'total_price' => 25.00,
        ]);

        $service = app(CustomerSegmentationService::class);
        $segment = $service->recalculateForUser($user);

        $this->assertEquals('at_risk', $segment->segment);
    }

    public function test_inactive_130_day_user_classified_as_churned()
    {
        $user = User::factory()->create(['role' => 'client']);
        
        Reservation::create([
            'user_id' => $user->id,
            'barber_id' => $this->barber->id,
            'reservation_date' => now()->subDays(130)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'completed',
            'total_price' => 25.00,
        ]);

        $service = app(CustomerSegmentationService::class);
        $segment = $service->recalculateForUser($user);

        $this->assertEquals('churned', $segment->segment);
    }

    public function test_recalculate_all_updates_segments_in_db()
    {
        $user = User::factory()->create(['role' => 'client']);

        $service = app(CustomerSegmentationService::class);
        $service->recalculateAll();

        $this->assertDatabaseHas('customer_segments', [
            'user_id' => $user->id,
        ]);
    }

    public function test_admin_can_view_segment_summary()
    {
        $user = User::factory()->create(['role' => 'client']);
        CustomerSegment::create([
            'user_id' => $user->id,
            'segment' => 'vip',
            'last_calculated_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/ai/segments');

        $response->assertOk();
    }

    public function test_admin_can_view_churn_risk_list()
    {
        $user = User::factory()->create(['role' => 'client']);
        CustomerSegment::create([
            'user_id' => $user->id,
            'segment' => 'at_risk',
            'last_calculated_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/ai/segments');

        $response->assertOk();
    }
}

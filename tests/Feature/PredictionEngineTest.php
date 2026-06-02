<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Payment;
use App\Models\PredictionSnapshot;
use App\Models\Reservation;
use App\Models\User;
use App\Services\PredictionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PredictionEngineTest extends TestCase
{
    use RefreshDatabase;

    private User $client;
    private Barber $barber;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = User::factory()->create(['role' => 'client']);
        
        $barberUser = User::factory()->create(['role' => 'barber']);
        $this->barber = Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Top talent barber',
            'experience_years' => 5,
        ]);
    }

    public function test_booking_prediction_returns_7_day_array()
    {
        $service = app(PredictionService::class);
        $predictions = $service->predictBookingsNextWeek();

        $this->assertCount(7, $predictions);
        $this->assertArrayHasKey('date', $predictions[0]);
        $this->assertArrayHasKey('predicted', $predictions[0]);
    }

    public function test_peak_hours_prediction_returns_hourly_distribution()
    {
        $service = app(PredictionService::class);
        $distribution = $service->predictPeakHours();

        $this->assertCount(24, $distribution);
        $this->assertArrayHasKey('hour', $distribution[0]);
        $this->assertArrayHasKey('intensity', $distribution[0]);
    }

    public function test_revenue_forecast_returns_positive_float()
    {
        // Create dummy reservations
        $res1 = Reservation::create([
            'user_id' => $this->client->id,
            'barber_id' => $this->barber->id,
            'reservation_date' => now()->subDays(10)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'completed',
            'total_price' => 50.00,
        ]);

        $res2 = Reservation::create([
            'user_id' => $this->client->id,
            'barber_id' => $this->barber->id,
            'reservation_date' => now()->subDays(5)->toDateString(),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'completed',
            'total_price' => 100.00,
        ]);

        // Seed past payments linked to reservations
        Payment::create([
            'reservation_id' => $res1->id,
            'user_id' => $this->client->id,
            'amount' => 50.00,
            'status' => 'completed',
            'provider' => 'stripe',
            'transaction_id' => 'ch_test_1',
            'created_at' => now()->subDays(10),
        ]);

        Payment::create([
            'reservation_id' => $res2->id,
            'user_id' => $this->client->id,
            'amount' => 100.00,
            'status' => 'completed',
            'provider' => 'stripe',
            'transaction_id' => 'ch_test_2',
            'created_at' => now()->subDays(5),
        ]);

        $service = app(PredictionService::class);
        $forecast = $service->predictRevenue(30);

        $this->assertGreaterThanOrEqual(0.0, $forecast);
    }

    public function test_barber_performance_snapshot_stored_correctly()
    {
        $service = app(PredictionService::class);
        $service->snapshotPredictions();

        $this->assertDatabaseHas('prediction_snapshots', [
            'type' => 'barber_performance',
            'barber_id' => $this->barber->id,
        ]);
    }

    public function test_prediction_snapshot_retrieval_by_type()
    {
        PredictionSnapshot::create([
            'type' => 'bookings_next_week',
            'prediction' => ['test' => 'data'],
            'confidence' => 0.75,
            'calculated_at' => now(),
        ]);

        $service = app(PredictionService::class);
        $snapshot = $service->getLatestSnapshot('bookings_next_week');

        $this->assertNotNull($snapshot);
        $this->assertEquals(['test' => 'data'], $snapshot->prediction);
    }
}

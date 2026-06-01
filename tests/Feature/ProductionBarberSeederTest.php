<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\User;
use Database\Seeders\ProductionBarberSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProductionBarberSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_barbers_have_bookable_schedules(): void
    {
        Carbon::setTestNow('2026-05-18 08:00:00');

        $this->seed(ProductionBarberSeeder::class);

        $client = User::factory()->create(['role' => 'client']);
        $barber = Barber::with('schedules')->firstOrFail();

        $this->assertCount(7, $barber->schedules);
        $this->assertTrue($barber->schedules->where('is_available', true)->isNotEmpty());

        $this->actingAs($client)
            ->get("/book/{$barber->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Booking/SelectSlot')
                ->has('availableDates.0.slots.0'));
    }
}

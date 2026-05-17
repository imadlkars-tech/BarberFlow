<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarberAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_barber_can_access_barber_dashboard_and_navigation_routes(): void
    {
        $barberUser = User::factory()->create(['role' => 'barber']);
        Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Test barber',
            'experience_years' => 5,
        ]);

        $this->actingAs($barberUser)->get('/barber/dashboard')->assertOk();
        $this->actingAs($barberUser)->get('/barber/calendar')->assertOk();
        $this->actingAs($barberUser)->get('/barber/schedule')->assertOk();
        $this->actingAs($barberUser)->get('/barber/reservations')->assertOk();
        $this->actingAs($barberUser)->getJson('/api/notifications')->assertOk()->assertJsonStructure([
            'notifications',
            'unreadCount',
        ]);
    }

    public function test_barber_is_redirected_once_from_non_barber_areas(): void
    {
        $barberUser = User::factory()->create(['role' => 'barber']);
        Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Test barber',
            'experience_years' => 5,
        ]);

        $this->actingAs($barberUser)->get('/dashboard')->assertRedirect('/barber/dashboard');
        $this->actingAs($barberUser)->get('/admin/dashboard')->assertRedirect('/barber/dashboard');
    }
}

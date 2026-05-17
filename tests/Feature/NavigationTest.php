<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_layout_navigation_routes_resolve_for_their_roles(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Navigation test barber',
            'experience_years' => 3,
        ]);
        $client = User::factory()->create(['role' => 'client']);

        foreach (['/admin/dashboard', '/admin/users', '/admin/barbers', '/admin/reservations'] as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }

        foreach (['/barber/dashboard', '/barber/calendar', '/barber/schedule', '/barber/reservations'] as $uri) {
            $this->actingAs($barberUser)->get($uri)->assertOk();
        }

        foreach (['/dashboard', '/barbers', '/reservations', '/favorites', '/services'] as $uri) {
            $this->actingAs($client)->get($uri)->assertOk();
        }
    }

    public function test_logout_navigation_clears_authenticated_session(): void
    {
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)->post('/logout')->assertRedirect('/');
        $this->assertGuest('web');
    }
}

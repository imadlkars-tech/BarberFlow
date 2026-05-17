<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}

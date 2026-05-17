<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_admin_dashboard_and_navigation_routes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/barbers')->assertOk();
        $this->actingAs($admin)->get('/admin/reservations')->assertOk();
        $this->actingAs($admin)->getJson('/api/notifications')->assertOk()->assertJsonStructure([
            'notifications',
            'unreadCount',
        ]);
    }

    public function test_admin_is_redirected_once_from_non_admin_areas(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/admin/dashboard');
        $this->actingAs($admin)->get('/barber/dashboard')->assertRedirect('/admin/dashboard');
    }
}

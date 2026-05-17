<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_client_is_blocked_from_admin_and_barber_routes(): void
    {
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)->get('/dashboard')->assertOk();
        $this->actingAs($client)->get('/admin/dashboard')->assertRedirect(route('dashboard'));
        $this->actingAs($client)->get('/barber/dashboard')->assertRedirect(route('dashboard'));
    }

    public function test_admin_is_blocked_from_client_and_barber_routes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
        $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get('/barber/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get('/reservations')->assertRedirect(route('admin.dashboard'));
    }

    public function test_barber_is_blocked_from_client_and_admin_routes(): void
    {
        $barberUser = User::factory()->create(['role' => 'barber']);

        Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Production test barber',
            'experience_years' => 5,
        ]);

        $this->actingAs($barberUser)->get('/barber/dashboard')->assertOk();
        $this->actingAs($barberUser)->get('/dashboard')->assertRedirect(route('barber.dashboard'));
        $this->actingAs($barberUser)->get('/admin/dashboard')->assertRedirect(route('barber.dashboard'));
        $this->actingAs($barberUser)->get('/reservations')->assertRedirect(route('barber.dashboard'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MiddlewareLoopTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_middleware_never_redirects_to_current_route(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $admin = User::factory()->create(['role' => 'admin']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Loop test barber',
            'experience_years' => 3,
        ]);

        $this->actingAs($client)->get('/admin/dashboard')->assertRedirect('/dashboard');
        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/admin/dashboard');
        $this->actingAs($barberUser)->get('/dashboard')->assertRedirect('/barber/dashboard');
    }

    public function test_invalid_role_is_forbidden_instead_of_looping_to_client_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'invalid-role']);

        $this->actingAs($user)->get('/dashboard')->assertForbidden();
        $this->actingAs($user)->get('/role.redirect')->assertForbidden();
    }

    public function test_barber_without_profile_is_forbidden_instead_of_redirect_looping(): void
    {
        $barberUser = User::factory()->create(['role' => 'barber']);

        $this->actingAs($barberUser)->get('/barber/dashboard')->assertForbidden();
        $this->actingAs($barberUser)->get('/barber/schedule')->assertForbidden();
        $this->actingAs($barberUser)->get('/barber/reservations')->assertForbidden();
        $this->actingAs($barberUser)->get('/barber/calendar')->assertForbidden();
    }
}

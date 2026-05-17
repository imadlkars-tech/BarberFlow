<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_redirects_each_role_to_canonical_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'role' => 'admin',
        ]);
        $barberUser = User::factory()->create([
            'email' => 'barber@example.test',
            'role' => 'barber',
        ]);
        Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Auth flow barber',
            'experience_years' => 4,
        ]);
        $client = User::factory()->create([
            'email' => 'client@example.test',
            'role' => 'client',
        ]);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard', absolute: false));
        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', [
            'email' => $barberUser->email,
            'password' => 'password',
        ])->assertRedirect(route('barber.dashboard', absolute: false));
        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', [
            'email' => $client->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_login_ignores_stale_intended_url(): void
    {
        $client = User::factory()->create([
            'email' => 'fresh-client@example.test',
            'role' => 'client',
        ]);

        $this->withSession(['url.intended' => route('admin.dashboard')])
            ->post('/login', [
                'email' => $client->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_role_redirect_route_uses_authenticated_user_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('role.redirect', absolute: false))
            ->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_authenticated_guest_route_redirects_once_to_role_redirect(): void
    {
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->get('/login')
            ->assertRedirect('/role.redirect');

        $this->actingAs($client)
            ->get('/role.redirect')
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_invalid_role_cannot_self_redirect_loop(): void
    {
        $user = User::factory()->create(['role' => 'manager']);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertForbidden();

        $this->actingAs($user)
            ->get('/role.redirect')
            ->assertForbidden();
    }
}

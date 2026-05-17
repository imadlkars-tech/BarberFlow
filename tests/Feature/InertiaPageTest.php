<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InertiaPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_and_dashboard_pages_resolve_expected_inertia_components(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Inertia test barber',
            'experience_years' => 3,
        ]);
        $client = User::factory()->create(['role' => 'client']);

        $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
        $this->get('/register')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Admin/Dashboard'));
        $this->actingAs($barberUser)->get('/barber/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Barber/Dashboard'));
        $this->actingAs($client)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Dashboard'));
    }
}

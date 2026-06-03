<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Organization;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\BarberRankingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SetCurrentOrganizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/tenant-probe', function () {
            return response()->json([
                'organization_id' => app('org_id'),
                'organization_name' => app('org')->name,
            ]);
        });

        Route::middleware('web')->get('/tenant-services-probe', function () {
            return response()->json([
                'service_names' => Service::query()->pluck('name')->all(),
            ]);
        });

        Route::middleware('web')->get('/tenant-ranking-probe', function () {
            return response()->json([
                'barber_names' => app(BarberRankingService::class)
                    ->topBarbers(10)
                    ->pluck('name')
                    ->all(),
            ]);
        });
    }

    public function test_user_with_organization_can_access_app(): void
    {
        $user = User::factory()->withoutOrganization()->create();
        $organization = $this->createOrganization('Tenant A');
        $user->organizations()->attach($organization->id, ['role' => 'owner']);

        $this->actingAs($user)
            ->get('/tenant-probe')
            ->assertOk()
            ->assertJson([
                'organization_id' => $organization->id,
                'organization_name' => 'Tenant A',
            ]);
    }

    public function test_user_without_organization_is_forbidden(): void
    {
        $user = User::factory()->withoutOrganization()->create();

        $this->actingAs($user)
            ->get('/tenant-probe')
            ->assertForbidden();
    }

    public function test_middleware_resolves_organization_from_session_before_header(): void
    {
        $user = User::factory()->withoutOrganization()->create();
        $sessionOrganization = $this->createOrganization('Session Tenant');
        $headerOrganization = $this->createOrganization('Header Tenant');
        $user->organizations()->attach($sessionOrganization->id, ['role' => 'owner']);
        $user->organizations()->attach($headerOrganization->id, ['role' => 'member']);

        $this->actingAs($user)
            ->withSession(['organization_id' => $sessionOrganization->id])
            ->withHeader('X-Organization-ID', (string) $headerOrganization->id)
            ->get('/tenant-probe')
            ->assertOk()
            ->assertJson([
                'organization_id' => $sessionOrganization->id,
                'organization_name' => 'Session Tenant',
            ]);
    }

    public function test_middleware_resolves_organization_from_header(): void
    {
        $user = User::factory()->withoutOrganization()->create();
        $organization = $this->createOrganization('Header Tenant');
        $user->organizations()->attach($organization->id, ['role' => 'admin']);

        $this->actingAs($user)
            ->withHeader('X-Organization-ID', (string) $organization->id)
            ->get('/tenant-probe')
            ->assertOk()
            ->assertJson([
                'organization_id' => $organization->id,
                'organization_name' => 'Header Tenant',
            ]);
    }

    public function test_middleware_resolves_first_user_organization_from_pivot_relation(): void
    {
        $user = User::factory()->withoutOrganization()->create();
        $firstOrganization = $this->createOrganization('First Tenant');
        $secondOrganization = $this->createOrganization('Second Tenant');
        $user->organizations()->attach($secondOrganization->id, ['role' => 'member']);
        $user->organizations()->attach($firstOrganization->id, ['role' => 'owner']);

        $this->actingAs($user)
            ->get('/tenant-probe')
            ->assertOk()
            ->assertJson([
                'organization_id' => $firstOrganization->id,
                'organization_name' => 'First Tenant',
            ]);
    }

    public function test_missing_organization_context_returns_403_without_fatal_error(): void
    {
        $user = User::factory()->withoutOrganization()->create();

        $this->actingAs($user)
            ->withHeader('X-Organization-ID', '999999')
            ->get('/tenant-probe')
            ->assertForbidden();
    }

    public function test_organization_scoped_models_do_not_leak_between_tenants(): void
    {
        $user = User::factory()->withoutOrganization()->create();
        $firstOrganization = $this->createOrganization('Scoped Tenant A');
        $secondOrganization = $this->createOrganization('Scoped Tenant B');
        $user->organizations()->attach($firstOrganization->id, ['role' => 'owner']);

        Service::create([
            'organization_id' => $firstOrganization->id,
            'name' => 'Tenant A Cut',
            'duration_minutes' => 30,
            'price' => 100,
        ]);
        Service::create([
            'organization_id' => $secondOrganization->id,
            'name' => 'Tenant B Cut',
            'duration_minutes' => 45,
            'price' => 150,
        ]);

        $this->actingAs($user)
            ->get('/tenant-services-probe')
            ->assertOk()
            ->assertJson([
                'service_names' => ['Tenant A Cut'],
            ]);
    }

    public function test_pivot_role_is_available_from_user_and_organization_relationships(): void
    {
        $user = User::factory()->withoutOrganization()->create();
        $organization = $this->createOrganization('Pivot Tenant');

        $user->organizations()->attach($organization->id, ['role' => 'owner']);

        $this->assertSame('owner', $user->organizations()->first()->pivot->role);
        $this->assertSame('owner', $organization->users()->first()->pivot->role);
    }

    public function test_cached_ranking_results_do_not_leak_between_tenants(): void
    {
        Cache::flush();

        $firstUser = User::factory()->withoutOrganization()->create();
        $secondUser = User::factory()->withoutOrganization()->create();
        $firstOrganization = $this->createOrganization('Ranking Tenant A');
        $secondOrganization = $this->createOrganization('Ranking Tenant B');
        $firstUser->organizations()->attach($firstOrganization->id, ['role' => 'owner']);
        $secondUser->organizations()->attach($secondOrganization->id, ['role' => 'owner']);

        $this->createBarberForOrganization($firstOrganization, 'Tenant A Barber');
        $this->createBarberForOrganization($secondOrganization, 'Tenant B Barber');

        $this->actingAs($firstUser)
            ->get('/tenant-ranking-probe')
            ->assertOk()
            ->assertJson([
                'barber_names' => ['Tenant A Barber'],
            ]);

        $this->actingAs($secondUser)
            ->get('/tenant-ranking-probe')
            ->assertOk()
            ->assertJson([
                'barber_names' => ['Tenant B Barber'],
            ]);
    }

    public function test_activity_logs_created_without_middleware_inherit_subject_organization(): void
    {
        app()->forgetInstance('org');
        app()->forgetInstance('org_id');

        $organization = $this->createOrganization('Webhook Tenant');
        $client = User::factory()->withoutOrganization()->create();
        $barber = $this->createBarberForOrganization($organization, 'Webhook Barber');

        $reservation = Reservation::create([
            'organization_id' => $organization->id,
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'reservation_date' => now()->addDay()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'pending',
            'total_price' => 100,
        ]);

        app(ActivityLogService::class)->record('reservation.webhook_probe', $reservation);

        $this->assertDatabaseHas('activity_logs', [
            'organization_id' => $organization->id,
            'action' => 'reservation.webhook_probe',
            'model_type' => Reservation::class,
            'model_id' => $reservation->id,
        ]);
    }

    private function createOrganization(string $name, array $attributes = []): Organization
    {
        return Organization::create(array_merge([
            'name' => $name,
            'slug' => str($name)->slug() . '-' . str()->random(6),
            'is_active' => true,
        ], $attributes));
    }

    private function createBarberForOrganization(Organization $organization, string $name): Barber
    {
        $barberUser = User::factory()->withoutOrganization()->create([
            'name' => $name,
            'role' => 'barber',
        ]);
        $barberUser->organizations()->attach($organization->id, ['role' => 'barber']);

        return Barber::create([
            'organization_id' => $organization->id,
            'user_id' => $barberUser->id,
            'bio' => 'Tenant scoped barber',
            'experience_years' => 5,
            'rating' => 5.0,
        ]);
    }
}

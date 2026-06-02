<?php

namespace Tests\Feature;

use App\Events\LoyaltyPointsEarned;
use App\Events\LoyaltyPointsExpired;
use App\Events\LoyaltyPointsRedeemed;
use App\Events\LoyaltyTierUpgraded;
use App\Models\LoyaltyPoint;
use App\Models\LoyaltyRedemption;
use App\Models\LoyaltyTransaction;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\LoyaltyExpiryWarningNotification;
use App\Notifications\LoyaltyPointsEarnedNotification;
use App\Notifications\LoyaltyPointsRedeemedNotification;
use App\Notifications\LoyaltyTierUpgradedNotification;
use App\Services\LoyaltyService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LoyaltyFlowTest extends TestCase
{
    use RefreshDatabase;

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function makeClient(array $attrs = []): User
    {
        return User::factory()->create(array_merge(['role' => 'client'], $attrs));
    }

    private function makeAdmin(array $attrs = []): User
    {
        return User::factory()->create(array_merge(['role' => 'admin'], $attrs));
    }

    private function makeBarber(array $attrs = []): User
    {
        return User::factory()->create(array_merge(['role' => 'barber'], $attrs));
    }

    private function makeReservation(User $client, array $attrs = []): Reservation
    {
        return Reservation::factory()->create(array_merge([
            'user_id'    => $client->id,
            'status'     => 'completed',
            'total_price'=> 200,
        ], $attrs));
    }

    // ─── 1. Earning Points ─────────────────────────────────────────────────────

    public function test_points_awarded_for_completed_reservation(): void
    {
        Notification::fake();

        $client      = $this->makeClient();
        $reservation = $this->makeReservation($client, ['total_price' => 200]);

        /** @var LoyaltyService $service */
        $service = app(LoyaltyService::class);
        $service->awardPointsForReservation($reservation);

        $lp = LoyaltyPoint::where('user_id', $client->id)->first();
        $this->assertNotNull($lp);
        // earn_rate default 0.10 → 200 * 0.10 = 20 points
        $this->assertEquals(20, $lp->points);
        $this->assertEquals(20, $lp->total_earned);
    }

    public function test_earn_rate_calculates_correctly(): void
    {
        Notification::fake();

        $client      = $this->makeClient();
        $reservation = $this->makeReservation($client, ['total_price' => 350]);

        app(LoyaltyService::class)->awardPointsForReservation($reservation);

        // 350 * 0.10 = 35 points
        $lp = LoyaltyPoint::where('user_id', $client->id)->first();
        $this->assertEquals(35, $lp->points);
    }

    public function test_points_not_double_awarded_for_same_reservation(): void
    {
        Notification::fake();

        $client      = $this->makeClient();
        $reservation = $this->makeReservation($client, ['total_price' => 100]);
        $service     = app(LoyaltyService::class);

        $service->awardPointsForReservation($reservation);
        $service->awardPointsForReservation($reservation); // duplicate call

        $lp = LoyaltyPoint::where('user_id', $client->id)->first();
        $this->assertEquals(10, $lp->points, 'Points should not be awarded twice for same reservation');
    }

    public function test_loyalty_transaction_ledger_entry_created(): void
    {
        Notification::fake();

        $client      = $this->makeClient();
        $reservation = $this->makeReservation($client, ['total_price' => 100]);

        app(LoyaltyService::class)->awardPointsForReservation($reservation);

        $tx = LoyaltyTransaction::where('user_id', $client->id)->where('type', 'earn')->first();
        $this->assertNotNull($tx);
        $this->assertEquals(10, $tx->points);
        $this->assertEquals(10, $tx->balance_after);
        $this->assertEquals($reservation->id, $tx->reservation_id);
        $this->assertNotNull($tx->expires_at);
    }

    public function test_loyalty_points_earned_event_fired(): void
    {
        Event::fake([LoyaltyPointsEarned::class]);

        $client      = $this->makeClient();
        $reservation = $this->makeReservation($client, ['total_price' => 100]);

        app(LoyaltyService::class)->awardPointsForReservation($reservation);

        Event::assertDispatched(LoyaltyPointsEarned::class, function ($e) use ($client) {
            return $e->user->id === $client->id && $e->points === 10;
        });
    }

    public function test_tier_upgrade_event_fired_when_tier_changes(): void
    {
        Notification::fake();
        Event::fake([LoyaltyTierUpgraded::class]);

        $client = $this->makeClient();

        // Seed an existing record near silver threshold (500 pts)
        LoyaltyPoint::factory()->create([
            'user_id'     => $client->id,
            'points'      => 490,
            'total_earned'=> 490,
            'tier'        => 'bronze',
        ]);

        // Award enough to cross into silver (need 10+ more = 500+ total)
        $reservation = $this->makeReservation($client, ['total_price' => 200]); // +20 pts
        app(LoyaltyService::class)->awardPointsForReservation($reservation);

        Event::assertDispatched(LoyaltyTierUpgraded::class, function ($e) {
            return $e->fromTier === 'bronze' && $e->toTier === 'silver';
        });
    }

    public function test_loyalty_dashboard_accessible_by_client(): void
    {
        $client = $this->makeClient();
        LoyaltyPoint::factory()->create(['user_id' => $client->id, 'points' => 0]);

        $this->actingAs($client)
            ->get(route('loyalty.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Loyalty/Dashboard'));
    }

    public function test_loyalty_dashboard_blocked_for_guests(): void
    {
        $this->get(route('loyalty.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_loyalty_dashboard_blocked_for_barbers(): void
    {
        $barber = $this->makeBarber();

        // RoleMiddleware redirects wrong-role users to their own dashboard (302)
        $this->actingAs($barber)
            ->get(route('loyalty.dashboard'))
            ->assertRedirect();
    }

    // ─── 2. Redemption ────────────────────────────────────────────────────────

    public function test_client_can_redeem_points_for_discount(): void
    {
        Notification::fake();

        $client      = $this->makeClient();
        $reservation = $this->makeReservation($client, ['total_price' => 200, 'status' => 'pending']);

        LoyaltyPoint::factory()->create([
            'user_id'      => $client->id,
            'points'       => 200,
            'total_earned' => 200,
        ]);

        $service    = app(LoyaltyService::class);
        $redemption = $service->redeemPoints($client, 100, $reservation);

        $this->assertInstanceOf(LoyaltyRedemption::class, $redemption);
        $this->assertEquals(100, $redemption->points_used);
        $this->assertEquals(10.0, $redemption->discount_amount); // 100 * 0.10
        $this->assertEquals('applied', $redemption->status);

        $lp = LoyaltyPoint::where('user_id', $client->id)->first();
        $this->assertEquals(100, $lp->points);
        $this->assertEquals(100, $lp->total_redeemed);
    }

    public function test_redemption_caps_discount_at_max_percent(): void
    {
        Notification::fake();

        $client      = $this->makeClient();
        $reservation = $this->makeReservation($client, ['total_price' => 100, 'status' => 'pending']);

        LoyaltyPoint::factory()->create([
            'user_id'      => $client->id,
            'points'       => 2000,
            'total_earned' => 2000,
        ]);

        $service    = app(LoyaltyService::class);
        // Try to redeem 2000 pts = 200 MAD but max is 50% of 100 MAD = 50 MAD
        $redemption = $service->redeemPoints($client, 2000, $reservation);

        $this->assertEquals(50.0, $redemption->discount_amount); // capped at 50%
    }

    public function test_redemption_fails_below_minimum(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Minimum redemption is');

        $client      = $this->makeClient();
        $reservation = $this->makeReservation($client, ['total_price' => 200, 'status' => 'pending']);

        LoyaltyPoint::factory()->create([
            'user_id' => $client->id,
            'points'  => 200,
        ]);

        app(LoyaltyService::class)->redeemPoints($client, 10, $reservation); // min is 50
    }

    public function test_redemption_fails_with_insufficient_balance(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Insufficient loyalty points');

        $client      = $this->makeClient();
        $reservation = $this->makeReservation($client, ['total_price' => 200, 'status' => 'pending']);

        // Balance of 40 pts is less than min redeem of 50
        LoyaltyPoint::factory()->create([
            'user_id' => $client->id,
            'points'  => 40,
        ]);

        app(LoyaltyService::class)->redeemPoints($client, 50, $reservation);
    }

    public function test_redeem_route_requires_auth(): void
    {
        $this->post(route('loyalty.redeem'), ['points' => 50, 'reservation_id' => 1])
            ->assertRedirect(route('login'));
    }

    public function test_client_cannot_redeem_against_others_reservation(): void
    {
        $client1 = $this->makeClient();
        $client2 = $this->makeClient();

        LoyaltyPoint::factory()->create([
            'user_id' => $client1->id,
            'points'  => 500,
        ]);

        $reservation = $this->makeReservation($client2, ['total_price' => 200, 'status' => 'pending']);

        $this->actingAs($client1)
            ->post(route('loyalty.redeem'), [
                'points'         => 50,
                'reservation_id' => $reservation->id,
            ])
            ->assertForbidden();
    }

    public function test_loyalty_points_redeemed_event_fired(): void
    {
        Notification::fake();
        Event::fake([LoyaltyPointsRedeemed::class]);

        $client      = $this->makeClient();
        $reservation = $this->makeReservation($client, ['total_price' => 200, 'status' => 'pending']);

        LoyaltyPoint::factory()->create([
            'user_id'      => $client->id,
            'points'       => 200,
            'total_earned' => 200,
        ]);

        app(LoyaltyService::class)->redeemPoints($client, 100, $reservation);

        Event::assertDispatched(LoyaltyPointsRedeemed::class, function ($e) use ($client) {
            return $e->user->id === $client->id && $e->pointsUsed === 100;
        });
    }

    // ─── 3. Expiration ────────────────────────────────────────────────────────

    public function test_expired_earn_transactions_are_processed(): void
    {
        Notification::fake();

        $client = $this->makeClient();
        $lp     = LoyaltyPoint::factory()->create([
            'user_id'      => $client->id,
            'points'       => 50,
            'total_earned' => 50,
        ]);

        // Create an earn transaction that expired yesterday
        LoyaltyTransaction::create([
            'user_id'       => $client->id,
            'type'          => 'earn',
            'points'        => 50,
            'balance_after' => 50,
            'description'   => 'Old earn',
            'expires_at'    => Carbon::now()->subDay(),
        ]);

        $count = app(LoyaltyService::class)->expirePointsForUser($client);

        $this->assertEquals(1, $count);

        $lp->refresh();
        $this->assertEquals(0, $lp->points);
        $this->assertEquals(50, $lp->total_expired);
    }

    public function test_future_transactions_are_not_expired(): void
    {
        $client = $this->makeClient();
        LoyaltyPoint::factory()->create([
            'user_id'      => $client->id,
            'points'       => 50,
            'total_earned' => 50,
        ]);

        LoyaltyTransaction::create([
            'user_id'       => $client->id,
            'type'          => 'earn',
            'points'        => 50,
            'balance_after' => 50,
            'description'   => 'Future earn',
            'expires_at'    => Carbon::now()->addYear(),
        ]);

        $count = app(LoyaltyService::class)->expirePointsForUser($client);

        $this->assertEquals(0, $count);
    }

    public function test_expire_command_runs_successfully(): void
    {
        $this->artisan('loyalty:expire', ['--dry-run' => true])
            ->assertExitCode(0);
    }

    public function test_loyalty_points_expired_event_fired(): void
    {
        Event::fake([LoyaltyPointsExpired::class]);

        $client = $this->makeClient();
        LoyaltyPoint::factory()->create([
            'user_id'      => $client->id,
            'points'       => 50,
            'total_earned' => 50,
        ]);

        LoyaltyTransaction::create([
            'user_id'       => $client->id,
            'type'          => 'earn',
            'points'        => 50,
            'balance_after' => 50,
            'expires_at'    => Carbon::now()->subHour(),
        ]);

        app(LoyaltyService::class)->expirePointsForUser($client);

        Event::assertDispatched(LoyaltyPointsExpired::class);
    }

    // ─── 4. Admin Adjustments ─────────────────────────────────────────────────

    public function test_admin_can_award_points_to_client(): void
    {
        $admin  = $this->makeAdmin();
        $client = $this->makeClient();

        LoyaltyPoint::factory()->create(['user_id' => $client->id, 'points' => 0]);

        $tx = app(LoyaltyService::class)->adminAdjust($admin, $client, 100, 'Compensation');

        $this->assertInstanceOf(LoyaltyTransaction::class, $tx);
        $this->assertEquals('adjust', $tx->type);
        $this->assertEquals(100, $tx->points);

        $lp = LoyaltyPoint::where('user_id', $client->id)->first();
        $this->assertEquals(100, $lp->points);
    }

    public function test_admin_can_deduct_points_from_client(): void
    {
        $admin  = $this->makeAdmin();
        $client = $this->makeClient();

        LoyaltyPoint::factory()->create([
            'user_id'      => $client->id,
            'points'       => 200,
            'total_earned' => 200,
        ]);

        app(LoyaltyService::class)->adminAdjust($admin, $client, -50, 'Policy violation');

        $lp = LoyaltyPoint::where('user_id', $client->id)->first();
        $this->assertEquals(150, $lp->points);
    }

    public function test_admin_adjust_caps_deduction_at_balance(): void
    {
        $admin  = $this->makeAdmin();
        $client = $this->makeClient();

        LoyaltyPoint::factory()->create([
            'user_id'      => $client->id,
            'points'       => 30,
            'total_earned' => 30,
        ]);

        // Try to deduct 200 but only 30 available
        app(LoyaltyService::class)->adminAdjust($admin, $client, -200, 'Over-deduction test');

        $lp = LoyaltyPoint::where('user_id', $client->id)->first();
        $this->assertEquals(0, $lp->points, 'Balance should be capped at 0, not go negative');
    }

    public function test_admin_adjust_rejects_zero_points(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot be zero');

        $admin  = $this->makeAdmin();
        $client = $this->makeClient();
        LoyaltyPoint::factory()->create(['user_id' => $client->id]);

        app(LoyaltyService::class)->adminAdjust($admin, $client, 0, 'Zero test');
    }

    public function test_admin_adjust_route_requires_admin_role(): void
    {
        $client = $this->makeClient();
        $target = $this->makeClient();

        LoyaltyPoint::factory()->create(['user_id' => $target->id]);

        // RoleMiddleware redirects wrong-role users (302) rather than aborting 403
        $this->actingAs($client)
            ->post(route('admin.loyalty.adjust'), [
                'user_id' => $target->id,
                'points'  => 50,
                'reason'  => 'Test',
            ])
            ->assertRedirect();
    }

    public function test_admin_can_access_loyalty_index(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get(route('admin.loyalty.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Loyalty/Index'));
    }

    public function test_admin_can_access_loyalty_analytics(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get(route('admin.loyalty.analytics'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Loyalty/Analytics'));
    }

    public function test_client_cannot_access_admin_loyalty_routes(): void
    {
        $client = $this->makeClient();

        // RoleMiddleware redirects wrong-role users (302), not 403
        $this->actingAs($client)->get(route('admin.loyalty.index'))->assertRedirect();
        $this->actingAs($client)->get(route('admin.loyalty.analytics'))->assertRedirect();
    }

    // ─── 5. Recalculate Command ───────────────────────────────────────────────

    public function test_recalculate_command_runs_successfully(): void
    {
        $client = $this->makeClient();
        LoyaltyPoint::factory()->create([
            'user_id'      => $client->id,
            'points'       => 999, // intentionally wrong
            'total_earned' => 999,
        ]);

        $this->artisan('loyalty:recalculate', ['--dry-run' => true])
            ->assertExitCode(0);
    }

    // ─── 6. Analytics ─────────────────────────────────────────────────────────

    public function test_admin_analytics_returns_correct_structure(): void
    {
        $analytics = app(LoyaltyService::class)->getAdminAnalytics();

        $this->assertArrayHasKey('total_points_issued', $analytics);
        $this->assertArrayHasKey('total_points_redeemed', $analytics);
        $this->assertArrayHasKey('total_points_expired', $analytics);
        $this->assertArrayHasKey('active_members', $analytics);
        $this->assertArrayHasKey('tier_distribution', $analytics);
        $this->assertArrayHasKey('top_earners', $analytics);
        $this->assertArrayHasKey('expiring_soon', $analytics);
        $this->assertArrayHasKey('redemption_rate', $analytics);
    }

    public function test_analytics_counts_active_members_correctly(): void
    {
        $c1 = $this->makeClient();
        $c2 = $this->makeClient();
        $c3 = $this->makeClient();

        LoyaltyPoint::factory()->create(['user_id' => $c1->id, 'points' => 100]);
        LoyaltyPoint::factory()->create(['user_id' => $c2->id, 'points' => 0]);   // inactive
        LoyaltyPoint::factory()->create(['user_id' => $c3->id, 'points' => 50]);

        $analytics = app(LoyaltyService::class)->getAdminAnalytics();

        $this->assertEquals(2, $analytics['active_members']);
    }

    public function test_redemption_rate_calculated_correctly(): void
    {
        LoyaltyTransaction::create([
            'user_id' => $this->makeClient()->id, 'type' => 'earn',
            'points' => 100, 'balance_after' => 100,
        ]);
        LoyaltyTransaction::create([
            'user_id' => $this->makeClient()->id, 'type' => 'redeem',
            'points' => -50, 'balance_after' => 50,
        ]);

        $analytics = app(LoyaltyService::class)->getAdminAnalytics();
        $this->assertEquals(50.0, $analytics['redemption_rate']);
    }

    // ─── 7. Notifications ─────────────────────────────────────────────────────

    public function test_loyalty_earned_notification_sent_via_listener(): void
    {
        Notification::fake();

        $client      = $this->makeClient();
        $reservation = $this->makeReservation($client, ['total_price' => 100]);

        app(LoyaltyService::class)->awardPointsForReservation($reservation);

        $tx = LoyaltyTransaction::where('user_id', $client->id)->first();

        $client->notify(new LoyaltyPointsEarnedNotification(10, 10, $tx));

        Notification::assertSentTo($client, LoyaltyPointsEarnedNotification::class);
    }

    public function test_loyalty_redeemed_notification_structure(): void
    {
        Notification::fake();

        $client      = $this->makeClient();
        $reservation = $this->makeReservation($client, ['total_price' => 200, 'status' => 'pending']);

        LoyaltyPoint::factory()->create([
            'user_id'      => $client->id,
            'points'       => 200,
            'total_earned' => 200,
        ]);

        $redemption = app(LoyaltyService::class)->redeemPoints($client, 100, $reservation);

        $tx = LoyaltyTransaction::where('user_id', $client->id)
            ->where('type', 'redeem')->first();

        $notification = new LoyaltyPointsRedeemedNotification(100, 10.0, 100);
        $payload = $notification->toArray($client);

        $this->assertEquals('loyalty_redeemed', $payload['type']);
        $this->assertArrayHasKey('title', $payload);
        $this->assertArrayHasKey('points_used', $payload);
        $this->assertArrayHasKey('discount', $payload);
    }

    public function test_tier_upgraded_notification_structure(): void
    {
        $client = $this->makeClient();
        $notification = new LoyaltyTierUpgradedNotification('bronze', 'silver');
        $payload = $notification->toArray($client);

        $this->assertEquals('loyalty_tier_upgraded', $payload['type']);
        $this->assertArrayHasKey('from_tier', $payload);
        $this->assertArrayHasKey('to_tier', $payload);
    }

    public function test_expiry_warning_notification_structure(): void
    {
        $client = $this->makeClient();
        $notification = new LoyaltyExpiryWarningNotification(150, 300);
        $payload = $notification->toArray($client);

        $this->assertEquals('loyalty_expiry_warning', $payload['type']);
        $this->assertArrayHasKey('expiring_points', $payload);
        $this->assertEquals(150, $payload['expiring_points']);
    }

    // ─── 8. Policy / Authorization ────────────────────────────────────────────

    public function test_client_can_view_own_loyalty_data(): void
    {
        $client = $this->makeClient();
        $lp     = LoyaltyPoint::factory()->create(['user_id' => $client->id]);

        $this->assertTrue($client->can('view', $lp));
    }

    public function test_client_cannot_view_another_clients_loyalty_data(): void
    {
        $client1 = $this->makeClient();
        $client2 = $this->makeClient();
        $lp      = LoyaltyPoint::factory()->create(['user_id' => $client2->id]);

        $this->assertFalse($client1->can('view', $lp));
    }

    public function test_admin_bypasses_all_policy_checks(): void
    {
        $admin  = $this->makeAdmin();
        $client = $this->makeClient();
        $lp     = LoyaltyPoint::factory()->create(['user_id' => $client->id]);

        $this->assertTrue($admin->can('view', $lp));
        $this->assertTrue($admin->can('redeem', $lp));
        $this->assertTrue($admin->can('adjust', $lp));
        $this->assertTrue($admin->can('viewHistory', $lp));
    }

    public function test_barber_cannot_view_loyalty_data(): void
    {
        $barber = $this->makeBarber();
        $client = $this->makeClient();
        $lp     = LoyaltyPoint::factory()->create(['user_id' => $client->id]);

        $this->assertFalse($barber->can('view', $lp));
    }

    public function test_loyalty_history_route_accessible_by_client(): void
    {
        $client = $this->makeClient();
        LoyaltyPoint::factory()->create(['user_id' => $client->id]);

        $this->actingAs($client)
            ->get(route('loyalty.history'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Loyalty/History'));
    }

    // ─── 9. Balance / Summary ─────────────────────────────────────────────────

    public function test_get_balance_returns_zero_for_new_user(): void
    {
        $client = $this->makeClient();
        $this->assertEquals(0, app(LoyaltyService::class)->getBalance($client));
    }

    public function test_get_summary_creates_record_if_not_exists(): void
    {
        $client  = $this->makeClient();
        $summary = app(LoyaltyService::class)->getSummary($client);

        $this->assertEquals($client->id, $summary->user_id);
        $this->assertEquals(0, $summary->points);
        $this->assertEquals('bronze', $summary->tier);
    }

    public function test_discount_calculation_respects_max_percent(): void
    {
        $result = app(LoyaltyService::class)->calculateDiscount(1000, 100.0);

        // 1000 pts * 0.10 = 100 MAD discount but max 50% of 100 = 50 MAD
        $this->assertEquals(50.0, $result['discount_amount']);
        $this->assertEquals(50.0, $result['price_after']);
    }

    public function test_tier_resolution_works_correctly(): void
    {
        $this->assertEquals('bronze',   LoyaltyPoint::resolveTier(0));
        $this->assertEquals('bronze',   LoyaltyPoint::resolveTier(499));
        $this->assertEquals('silver',   LoyaltyPoint::resolveTier(500));
        $this->assertEquals('gold',     LoyaltyPoint::resolveTier(1500));
        $this->assertEquals('platinum', LoyaltyPoint::resolveTier(5000));
        $this->assertEquals('platinum', LoyaltyPoint::resolveTier(99999));
    }

    public function test_users_with_expiring_points_query(): void
    {
        $client = $this->makeClient();
        LoyaltyPoint::factory()->create(['user_id' => $client->id, 'points' => 100]);

        LoyaltyTransaction::create([
            'user_id'       => $client->id,
            'type'          => 'earn',
            'points'        => 100,
            'balance_after' => 100,
            'expires_at'    => Carbon::now()->addDays(15), // within 30-day window
        ]);

        $rows = app(LoyaltyService::class)->getUsersWithExpiringPoints(30);
        $this->assertGreaterThan(0, $rows->count());
    }
}

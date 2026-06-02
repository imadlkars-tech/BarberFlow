<?php

namespace App\Console\Commands;

use App\Jobs\ProcessLoyaltyExpiry;
use App\Models\LoyaltyTransaction;
use App\Notifications\LoyaltyExpiryWarningNotification;
use App\Services\LoyaltyService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExpireLoyaltyPoints extends Command
{
    protected $signature = 'loyalty:expire
                            {--dry-run : List affected users without expiring}
                            {--warn : Send expiry warning notifications instead of expiring}
                            {--days=30 : Warning window in days (used with --warn)}';

    protected $description = 'Expire overdue loyalty points or send expiry warning notifications';

    public function handle(LoyaltyService $loyaltyService): int
    {
        $dryRun = $this->option('dry-run');
        $warn   = $this->option('warn');
        $days   = (int) $this->option('days');

        if ($warn) {
            return $this->sendExpiryWarnings($loyaltyService, $days);
        }

        return $this->expirePoints($loyaltyService, $dryRun);
    }

    private function expirePoints(LoyaltyService $loyaltyService, bool $dryRun): int
    {
        $userIds = LoyaltyTransaction::where('type', 'earn')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->distinct()
            ->pluck('user_id');

        if ($userIds->isEmpty()) {
            $this->info('No expired loyalty points found.');
            return 0;
        }

        $this->info("Found {$userIds->count()} user(s) with expired points.");

        if ($dryRun) {
            $this->table(['User ID'], $userIds->map(fn($id) => [$id])->toArray());
            $this->info('[Dry Run] No points were expired.');
            return 0;
        }

        $dispatched = 0;
        foreach ($userIds as $userId) {
            ProcessLoyaltyExpiry::dispatch($userId)->onQueue('default');
            $dispatched++;
        }

        $this->info("Dispatched {$dispatched} expiry job(s) to queue.");
        Log::info("loyalty:expire dispatched {$dispatched} ProcessLoyaltyExpiry jobs.");

        return 0;
    }

    private function sendExpiryWarnings(LoyaltyService $loyaltyService, int $days): int
    {
        $rows = $loyaltyService->getUsersWithExpiringPoints($days);

        if ($rows->isEmpty()) {
            $this->info("No users have points expiring within {$days} days.");
            return 0;
        }

        $this->info("Sending expiry warnings to {$rows->count()} user(s)...");

        foreach ($rows as $row) {
            $user = $row->user;
            if (!$user) {
                continue;
            }

            $user->notify(new LoyaltyExpiryWarningNotification(
                (int) $row->expiring_points,
                (int) optional(\App\Models\LoyaltyPoint::where('user_id', $user->id)->first())->points,
            ));

            $this->line("  → Warning sent to {$user->email} ({$row->expiring_points} pts expiring)");
        }

        return 0;
    }
}

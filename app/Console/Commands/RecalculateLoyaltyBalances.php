<?php

namespace App\Console\Commands;

use App\Models\LoyaltyPoint;
use App\Models\LoyaltyTransaction;
use App\Services\LoyaltyService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RecalculateLoyaltyBalances extends Command
{
    protected $signature = 'loyalty:recalculate
                            {--user= : Recalculate for a specific user ID only}
                            {--dry-run : Show what would change without saving}';

    protected $description = 'Recalculate loyalty point balances from the transaction ledger (admin utility)';

    public function handle(): int
    {
        $userId = $this->option('user');
        $dryRun = $this->option('dry-run');

        $query = LoyaltyPoint::query();
        if ($userId) {
            $query->where('user_id', $userId);
        }

        $loyaltyPoints = $query->get();

        if ($loyaltyPoints->isEmpty()) {
            $this->info('No loyalty point records found.');
            return 0;
        }

        $this->info("Recalculating balances for {$loyaltyPoints->count()} user(s)..." . ($dryRun ? ' [DRY RUN]' : ''));

        $updated = 0;

        foreach ($loyaltyPoints as $lp) {
            $transactions = LoyaltyTransaction::where('user_id', $lp->user_id)->get();

            $balance       = 0;
            $totalEarned   = 0;
            $totalRedeemed = 0;
            $totalExpired  = 0;

            foreach ($transactions as $tx) {
                if ($tx->type === 'earn' || ($tx->type === 'adjust' && $tx->points > 0)) {
                    $balance     += $tx->points;
                    $totalEarned += $tx->points;
                } elseif (in_array($tx->type, ['redeem', 'expire']) || ($tx->type === 'adjust' && $tx->points < 0)) {
                    $balance += $tx->points; // points is already negative
                    if ($tx->type === 'redeem') {
                        $totalRedeemed += abs($tx->points);
                    } elseif ($tx->type === 'expire') {
                        $totalExpired += abs($tx->points);
                    }
                } elseif ($tx->type === 'refund') {
                    $balance += $tx->points;
                }
            }

            $balance    = max(0, $balance);
            $newTier    = LoyaltyPoint::resolveTier($totalEarned);
            $hasChanges = $lp->points !== $balance
                || $lp->total_earned !== $totalEarned
                || $lp->total_redeemed !== $totalRedeemed
                || $lp->total_expired !== $totalExpired
                || $lp->tier !== $newTier;

            if ($hasChanges) {
                if (!$dryRun) {
                    $lp->update([
                        'points'         => $balance,
                        'total_earned'   => $totalEarned,
                        'total_redeemed' => $totalRedeemed,
                        'total_expired'  => $totalExpired,
                        'tier'           => $newTier,
                    ]);
                }

                $this->line("  User #{$lp->user_id}: balance {$lp->points}→{$balance}, tier {$lp->tier}→{$newTier}" . ($dryRun ? ' [NOT SAVED]' : ''));
                $updated++;
            }
        }

        $action = $dryRun ? 'Would update' : 'Updated';
        $this->info("{$action} {$updated} loyalty record(s).");
        Log::info("loyalty:recalculate completed. Updated: {$updated}");

        return 0;
    }
}

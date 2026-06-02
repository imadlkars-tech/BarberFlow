<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\LoyaltyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessLoyaltyExpiry implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 300;

    public function __construct(public readonly int $userId) {}

    public function handle(LoyaltyService $loyaltyService): void
    {
        $user = User::find($this->userId);

        if (!$user) {
            Log::warning("ProcessLoyaltyExpiry: User #{$this->userId} not found.");
            return;
        }

        $count = $loyaltyService->expirePointsForUser($user);

        if ($count > 0) {
            Log::info("ProcessLoyaltyExpiry: expired {$count} transaction(s) for User #{$user->id}");
        }
    }

    public function uniqueId(): string
    {
        return "loyalty_expiry_{$this->userId}";
    }
}

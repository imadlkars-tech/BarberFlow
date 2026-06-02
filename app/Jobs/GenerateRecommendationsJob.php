<?php

namespace App\Jobs;

use App\Events\RecommendationsGenerated;
use App\Models\User;
use App\Services\AIRecommendationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateRecommendationsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly int $userId) {}

    public function handle(AIRecommendationService $service): void
    {
        $user = User::find($this->userId);

        if (! $user || $user->role !== 'client') {
            return;
        }

        $recommendations = $service->generateForUser($user);
        $service->storeRecommendations($user, $recommendations);

        event(new RecommendationsGenerated($user->id, $recommendations->count()));
    }
}

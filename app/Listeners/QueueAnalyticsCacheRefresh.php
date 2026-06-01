<?php

namespace App\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;

class QueueAnalyticsCacheRefresh implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'analytics';
    public int $tries = 2;

    public function handle(object $event): void
    {
        Cache::forget('analytics:summary');
        Cache::forget('analytics:pro:v2');
        Cache::forget('barbers:top:10');
    }
}

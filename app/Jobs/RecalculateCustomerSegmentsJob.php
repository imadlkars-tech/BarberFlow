<?php

namespace App\Jobs;

use App\Events\CustomerSegmentUpdated;
use App\Models\User;
use App\Services\CustomerSegmentationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RecalculateCustomerSegmentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function handle(CustomerSegmentationService $service): void
    {
        User::where('role', 'client')->chunk(100, function ($users) use ($service) {
            foreach ($users as $user) {
                $oldSegment = $user->customerSegment?->segment ?? null;

                $segment = $service->recalculateForUser($user);

                // Fire event only when segment changed
                if ($oldSegment !== null && $oldSegment !== $segment->segment) {
                    event(new CustomerSegmentUpdated(
                        $user->id,
                        $oldSegment,
                        $segment->segment
                    ));
                }
            }
        });
    }
}

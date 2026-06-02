<?php

namespace App\Console\Commands;

use App\Jobs\GeneratePredictionsJob;
use App\Jobs\GenerateRecommendationsJob;
use App\Jobs\RecalculateCustomerSegmentsJob;
use App\Models\User;
use Illuminate\Console\Command;

class GenerateAiSnapshots extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ai:generate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalculate customer segments, generate predictions, and generate customer recommendations';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Dispatching customer segments recalculation...');
        RecalculateCustomerSegmentsJob::dispatch();

        $this->info('Dispatching predictions generation...');
        GeneratePredictionsJob::dispatch();

        $this->info('Dispatching personalized recommendations for all client users...');
        User::where('role', 'client')->chunk(100, function ($users) {
            foreach ($users as $user) {
                GenerateRecommendationsJob::dispatch($user->id);
            }
        });

        $this->info('All AI jobs dispatched successfully.');

        return 0;
    }
}

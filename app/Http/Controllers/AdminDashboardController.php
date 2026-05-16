<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use Inertia\Inertia;

class AdminDashboardController extends Controller
{
    protected $analytics;

    public function __construct(AnalyticsService $analytics)
    {
        $this->analytics = $analytics;
    }

    public function index()
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => $this->analytics->getAdminStats(),
        ]);
    }
}

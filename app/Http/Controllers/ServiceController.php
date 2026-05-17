<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class ServiceController extends Controller
{
    public function index()
    {
        return Inertia::render('Client/Services', [
            'services' => Cache::remember('services:index', now()->addMinutes(10), fn () => Service::query()
                ->get()),
        ]);
    }
}

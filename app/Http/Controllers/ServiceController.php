<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class ServiceController extends Controller
{
    public function index()
    {
        $cacheKey = 'services:index:org:' . (app()->has('org_id') ? app('org_id') : 'none');

        return Inertia::render('Client/Services', [
            'services' => Cache::remember($cacheKey, now()->addMinutes(30), fn () => Service::query()
                ->get()),
        ]);
    }
}

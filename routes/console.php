<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

Schedule::command('reservations:complete')->everyMinute();

// ── Loyalty scheduled jobs ────────────────────────────────────────────────
// Expire overdue points once per day at 02:00
Schedule::command('loyalty:expire')->dailyAt('02:00')->withoutOverlapping();

// Send 30-day expiry warnings once per day at 09:00
Schedule::command('loyalty:expire --warn --days=30')->dailyAt('09:00')->withoutOverlapping();

// ── Reminders scheduled jobs ──────────────────────────────────────────────
Schedule::command('reservations:remind')->everyFiveMinutes()->withoutOverlapping();

// ── AI scheduled jobs ─────────────────────────────────────────────────────
Schedule::command('ai:generate')->dailyAt('02:00')->withoutOverlapping();



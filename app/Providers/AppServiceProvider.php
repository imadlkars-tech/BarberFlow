<?php

namespace App\Providers;

use App\Events\MessageSent;
use App\Events\NotificationCreated;
use App\Events\PaymentFailed;
use App\Events\PaymentSucceeded;
use App\Events\ReservationCreated;
use App\Events\ReservationConfirmed;
use App\Listeners\LogNotificationCreated;
use App\Listeners\QueueAnalyticsCacheRefresh;
use App\Listeners\QueueMessageSentNotification;
use App\Listeners\QueuePaymentFailedNotification;
use App\Listeners\QueuePaymentSucceededNotification;
use App\Listeners\QueueReservationCreatedNotification;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('booking', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('payments', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('qr-scan', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('chat', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        Event::listen(ReservationCreated::class, QueueReservationCreatedNotification::class);
        Event::listen(ReservationCreated::class, QueueAnalyticsCacheRefresh::class);
        Event::listen(ReservationConfirmed::class, QueueAnalyticsCacheRefresh::class);
        Event::listen(PaymentSucceeded::class, QueuePaymentSucceededNotification::class);
        Event::listen(PaymentSucceeded::class, QueueAnalyticsCacheRefresh::class);
        Event::listen(PaymentFailed::class, QueuePaymentFailedNotification::class);
        Event::listen(MessageSent::class, QueueMessageSentNotification::class);
        Event::listen(NotificationCreated::class, LogNotificationCreated::class);
    }
}

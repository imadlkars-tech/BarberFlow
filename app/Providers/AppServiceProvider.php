<?php

namespace App\Providers;

use App\Events\MessageSent;
use App\Events\NotificationCreated;
use App\Events\PaymentFailed;
use App\Events\PaymentSucceeded;
use App\Events\ReservationCreated;
use App\Events\ReservationConfirmed;
use App\Events\LoyaltyPointsEarned;
use App\Events\LoyaltyPointsRedeemed;
use App\Events\LoyaltyPointsExpired;
use App\Events\LoyaltyTierUpgraded;
use App\Listeners\LogNotificationCreated;
use App\Listeners\QueueAnalyticsCacheRefresh;
use App\Listeners\QueueMessageSentNotification;
use App\Listeners\QueuePaymentFailedNotification;
use App\Listeners\QueuePaymentSucceededNotification;
use App\Listeners\QueueReservationCreatedNotification;
use App\Listeners\SendLoyaltyEarnedNotification;
use App\Listeners\SendLoyaltyRedeemedNotification;
use App\Listeners\SendLoyaltyExpiredNotification;
use App\Listeners\SendLoyaltyTierUpgradedNotification;
use App\Models\LoyaltyPoint;
use App\Models\Conversation;
use App\Policies\LoyaltyPolicy;
use App\Policies\ConversationPolicy;
use App\Events\ReservationReminderSent;
use App\Events\ReservationReminderFailed;
use App\Listeners\LogReminderSentActivity;
use App\Listeners\HandleFailedReminder;
use Illuminate\Support\Facades\Gate;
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
        $this->app->bind(\App\Contracts\SmsProviderInterface::class, function ($app) {
            $driver = config('services.sms.driver', env('SMS_DRIVER', 'mock'));
            if ($driver === 'twilio') {
                return new \App\Services\Sms\TwilioSmsProvider();
            }
            return new \App\Services\Sms\MockSmsProvider();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Bind Listeners
        \Illuminate\Support\Facades\Event::listen(
            \App\Events\ReservationConfirmed::class,
            \App\Listeners\SendReservationConfirmationSms::class
        );

        \Illuminate\Support\Facades\Event::listen(
            \App\Events\ReservationCancelled::class,
            \App\Listeners\SendReservationCancellationSms::class
        );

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

        // ── Loyalty events ────────────────────────────────────────────────────
        Event::listen(LoyaltyPointsEarned::class, SendLoyaltyEarnedNotification::class);
        Event::listen(LoyaltyPointsRedeemed::class, SendLoyaltyRedeemedNotification::class);
        Event::listen(LoyaltyPointsExpired::class, SendLoyaltyExpiredNotification::class);
        Event::listen(LoyaltyTierUpgraded::class, SendLoyaltyTierUpgradedNotification::class);

        // ── Reminder events ───────────────────────────────────────────────────
        Event::listen(ReservationReminderSent::class, LogReminderSentActivity::class);
        Event::listen(ReservationReminderFailed::class, HandleFailedReminder::class);

        // ── AI/Analytics events ───────────────────────────────────────────────
        Event::listen(
            \App\Events\CustomerSegmentUpdated::class,
            \App\Listeners\NotifySegmentChange::class
        );

        // ── Policies ──────────────────────────────────────────────────────────
        Gate::policy(LoyaltyPoint::class, LoyaltyPolicy::class);
        Gate::policy(Conversation::class, ConversationPolicy::class);
    }
}

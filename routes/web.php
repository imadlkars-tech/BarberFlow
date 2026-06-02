<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\BarberDashboardController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\LoyaltyController;

/*
|--------------------------------------------------------------------------
| ROOT ROUTE
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    $user = request()->user();

    if (! $user) {
        Log::debug('auth.root.guest', [
            'current_route' => request()->route()?->getName(),
            'path' => request()->path(),
            'redirect_target' => route('login', absolute: false),
        ]);

        return Inertia::render('Welcome');
    }

    $target = $user->redirectPath();

    Log::debug('auth.root.redirect', [
        'user_id' => $user->id,
        'role' => $user->role,
        'current_route' => request()->route()?->getName(),
        'path' => request()->path(),
        'redirect_target' => $target,
    ]);

    return redirect()->to($target);
});

/*
|--------------------------------------------------------------------------
| ROLE REDIRECT
|--------------------------------------------------------------------------
*/
Route::get('/role.redirect', function () {
    $user = request()->user();

    if (! $user) {
        return redirect()->route('login');
    }

    if (! $user->hasValidRole()) {
        Log::warning('auth.role_redirect.invalid_role', [
            'user_id' => $user->id,
            'role' => $user->role,
            'current_route' => request()->route()?->getName(),
            'path' => request()->path(),
            'decision' => 'abort_403',
        ]);

        abort(403, 'Invalid account role.');
    }

    $destination = $user->redirectPath();

    if (request()->getPathInfo() === $destination) {
        Log::warning('auth.role_redirect.self_redirect_blocked', [
            'user_id' => $user->id,
            'role' => $user->role,
            'current_route' => request()->route()?->getName(),
            'path' => request()->path(),
            'redirect_target' => $destination,
            'decision' => 'abort_403',
        ]);

        abort(403, 'Invalid role redirect target.');
    }

    Log::info('auth.role_redirect.redirect', [
        'user_id' => $user->id,
        'role' => $user->role,
        'current_route' => request()->route()?->getName(),
        'path' => request()->path(),
        'redirect_target' => $destination,
        'decision' => 'redirect_role_home',
    ]);

    return redirect()->to($destination);
})->middleware('auth')->name('role.redirect');

/*
|--------------------------------------------------------------------------
| AUTH ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware(['guest', 'throttle:10,1'])->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::post('/payments/webhook', [StripeWebhookController::class, 'handle'])
    ->name('payments.webhook');

Route::post('/subscriptions/webhook', [SubscriptionController::class, 'webhook'])
    ->name('subscription.webhook');

Route::get('/check-in/{qrCode}', [ReservationController::class, 'qrCheckInGateway'])
    ->middleware(['signed', 'throttle:qr-scan'])
    ->name('reservations.qr-check-in');

/*
|--------------------------------------------------------------------------
| PUBLIC MARKETPLACE PROFILE
|--------------------------------------------------------------------------
*/
Route::get('/barbers/{barberSlug}', [BookingController::class, 'publicProfile'])
    ->name('barbers.public');

/*
|--------------------------------------------------------------------------
| SHARED AUTHENTICATED UTILITY ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('/api/notifications', [NotificationController::class, 'index'])->name('notifications.api');
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::put('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::get('/chat', [ChatController::class, 'view'])
        ->name('chat.view');
    Route::get('/chat/conversations', [ChatController::class, 'index'])
        ->middleware('subscription:chat_access')
        ->name('chat.conversations');
    Route::get('/chat/{conversation}', [ChatController::class, 'show'])
        ->middleware('subscription:chat_access')
        ->name('chat.show');
    Route::post('/chat/{conversation}/message', [ChatController::class, 'storeMessage'])
        ->middleware(['throttle:chat', 'subscription:chat_access'])
        ->name('chat.message');
    Route::post('/chat/{conversation}/typing', [ChatController::class, 'typing'])
        ->middleware('throttle:chat')
        ->name('chat.typing');
    Route::post('/chat/{conversation}/read', [ChatController::class, 'markRead'])
        ->name('chat.read');
    Route::post('/chat/{conversation}/delivered', [ChatController::class, 'markDelivered'])
        ->name('chat.delivered');
    Route::put('/chat/{conversation}/status', [ChatController::class, 'updateStatus'])
        ->name('chat.status');
    Route::post('/chat/message/{message}/reaction', [ChatController::class, 'updateReaction'])
        ->name('chat.reaction');

    // Subscription routes
    Route::get('/plans', [SubscriptionController::class, 'plans'])->name('subscription.plans');
    Route::post('/subscribe', [SubscriptionController::class, 'subscribe'])->name('subscription.subscribe');
    Route::get('/subscription/portal', [SubscriptionController::class, 'portal'])->name('subscription.portal');
    Route::post('/subscription/cancel', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');
    Route::post('/subscription/resume', [SubscriptionController::class, 'resume'])->name('subscription.resume');
});

/*
|--------------------------------------------------------------------------
| CLIENT ACTION ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:client'])->group(function () {
    Route::get('/barbers', [BookingController::class, 'index'])->name('booking.barbers');
    Route::get('/book/{barber}', [BookingController::class, 'show'])->name('booking.select');
    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');

    Route::post('/book', [BookingController::class, 'store'])
        ->middleware(['throttle:booking', 'subscription:booking'])
        ->name('booking.store');

    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservations/{reservation}', [ReservationController::class, 'show'])->name('reservations.show');
    Route::put('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
    Route::put('/reservations/{reservation}/reschedule', [ReservationController::class, 'reschedule'])->name('reservations.reschedule');

    Route::get('/ai/recommendations', [AiController::class, 'recommendations'])
        ->middleware('subscription:ai_recommendations')
        ->name('ai.recommendations');

    Route::post('/ai/suggest', [AiController::class, 'suggest'])
        ->middleware('subscription:ai_recommendations')
        ->name('ai.suggest');

    Route::post('/ai/chat', [AiController::class, 'chat'])
        ->middleware('subscription:ai_recommendations')
        ->name('ai.chat');

    Route::get('/ai/slots', [AiController::class, 'slots'])
        ->middleware('subscription:ai_recommendations')
        ->name('ai.slots');

    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/barbers/{barber}/favorite', [FavoriteController::class, 'toggle'])->name('favorites.toggle');

    Route::post('/reviews', [ReviewController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('reviews.store');

    Route::match(['get', 'post'], '/checkout/{reservation}', [PaymentController::class, 'checkout'])
        ->middleware('throttle:payments')
        ->name('payment.checkout');

    Route::get('/payment/success', [PaymentController::class, 'success'])->name('payment.success');
    Route::post('/payments/intent', [PaymentController::class, 'createPaymentIntent'])
        ->middleware('throttle:payments')
        ->name('payments.intent');
    Route::post('/payments/intent/verify', [PaymentController::class, 'verifyPaymentIntent'])
        ->middleware('throttle:payments')
        ->name('payments.intent.verify');
    Route::post('/payments/local-card', [PaymentController::class, 'confirmLocalCard'])
        ->middleware('throttle:payments')
        ->name('payments.local-card');
    Route::post('/payments/checkout', [PaymentController::class, 'createCheckoutSession'])
        ->middleware('throttle:payments')
        ->name('payments.checkout');

    Route::get('/payment/cancel', function () {
        return redirect()->route('dashboard')->with('error', 'Payment cancelled.');
    })->name('payment.cancel');

    // ── Loyalty (client) ──────────────────────────────────────────────────
    Route::get('/loyalty', [LoyaltyController::class, 'dashboard'])->name('loyalty.dashboard');
    Route::get('/loyalty/history', [LoyaltyController::class, 'history'])->name('loyalty.history');
    Route::post('/loyalty/redeem', [LoyaltyController::class, 'redeem'])->name('loyalty.redeem');

    // ── Preferences ───────────────────────────────────────────────────────
    Route::put('/profile/preferences', [\App\Http\Controllers\NotificationPreferencesController::class, 'update'])->name('profile.preferences.update');
});

/*
|--------------------------------------------------------------------------
| CLIENT DASHBOARD
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:client'])->get('/dashboard', function () {
    $user = request()->user();

    if (! $user) {
        return redirect()->route('login');
    }

    return Inertia::render('Dashboard', [
        'upcomingReservations' => $user
            ->reservations()
            ->with('barber.user')
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('reservation_date', '>=', now()->toDateString())
            ->orderBy('reservation_date')
            ->orderBy('start_time')
            ->limit(5)
            ->get(),
    ]);
})->name('dashboard');

/*
|--------------------------------------------------------------------------
| ADMIN DASHBOARD ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/analytics/summary', [AnalyticsController::class, 'summary'])->name('admin.analytics.summary');
    Route::get('/analytics/pro', [AnalyticsController::class, 'pro'])->name('admin.analytics.pro');
    Route::get('/users', [AdminDashboardController::class, 'users'])->name('admin.users');
    Route::get('/barbers', [AdminDashboardController::class, 'barbers'])->name('admin.barbers');
    Route::get('/reservations', [AdminDashboardController::class, 'reservations'])->name('admin.reservations');
    Route::get('/chat/monitoring', [AdminDashboardController::class, 'chatMonitoring'])->name('admin.chat.monitoring');
    Route::get('/chat/conversations', [ChatController::class, 'adminIndex'])->name('admin.chat.conversations');

    // ── Loyalty (admin) ───────────────────────────────────────────────────
    Route::get('/loyalty', [LoyaltyController::class, 'adminIndex'])->name('admin.loyalty.index');
    Route::post('/loyalty/adjust', [LoyaltyController::class, 'adminAdjust'])->name('admin.loyalty.adjust');
    Route::get('/loyalty/analytics', [LoyaltyController::class, 'analytics'])->name('admin.loyalty.analytics');

    // ── AI/Analytics (admin) ──────────────────────────────────────────────
    Route::get('/ai/analytics', [AdminDashboardController::class, 'aiAnalytics'])->name('admin.ai.analytics');
    Route::get('/ai/segments', [AdminDashboardController::class, 'customerSegments'])->name('admin.ai.segments');
    Route::post('/ai/generate', [AdminDashboardController::class, 'triggerJobs'])->name('admin.ai.generate');
});

/*
|--------------------------------------------------------------------------
| BARBER DASHBOARD ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:barber'])->prefix('barber')->group(function () {
    Route::get('/dashboard', [BarberDashboardController::class, 'index'])->name('barber.dashboard');
    Route::get('/schedule', [BarberDashboardController::class, 'schedule'])->name('barber.schedule');
    Route::put('/schedule', [BarberDashboardController::class, 'updateSchedule'])->name('barber.schedule.update');
    Route::get('/reservations', [BarberDashboardController::class, 'reservations'])->name('barber.reservations');
    Route::get('/calendar', [BarberDashboardController::class, 'calendar'])->name('barber.calendar');
    Route::get('/check-in/{qrCode}', [ReservationController::class, 'scanCheckIn'])
        ->middleware('throttle:qr-scan')
        ->name('barber.check-in.scan');
    Route::put('/reservations/{reservation}/check-in', [ReservationController::class, 'checkIn'])
        ->middleware('throttle:qr-scan')
        ->name('barber.reservations.check-in');
    Route::put('/reservations/{reservation}/no-show', [ReservationController::class, 'markNoShow'])->name('barber.reservations.no-show');

    Route::put('/reservations/{reservation}/confirm', [ReservationController::class, 'confirm'])
        ->name('barber.reservations.confirm');
});

/*
|--------------------------------------------------------------------------
| HEALTH CHECK
|--------------------------------------------------------------------------
*/
Route::get('/health', function () {
    return response()->json([
        'status' => 'healthy',
        'timestamp' => now()
    ]);
});

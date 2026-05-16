<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\BarberDashboardController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\FavoriteController;

// Root Route: Redirects based on auth status
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('role.redirect');
    }
    return redirect()->route('login');
});

// Centralized Role Redirector
Route::get('/redirect', function () {
    $user = auth()->user();
    
    if ($user->isAdmin()) {
        return redirect()->route('admin.dashboard');
    } elseif ($user->isBarber()) {
        return redirect()->route('barber.dashboard');
    }
    
    return redirect()->route('dashboard');
})->middleware('auth')->name('role.redirect');

// Client Dashboard
Route::middleware(['auth', 'role:client'])->get('/dashboard', function () {
    return Inertia::render('Dashboard', [
        'upcomingReservations' => auth()->user()->reservations()
            ->with('barber.user')
            ->where('reservation_date', '>=', now()->toDateString())
            ->get(),
    ]);
})->name('dashboard');

// Auth routes (Stable Breeze-like)
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

// Core Booking System
Route::middleware(['auth'])->group(function () {
    Route::get('/barbers', [BookingController::class, 'index'])->name('booking.barbers');
    Route::get('/book/{barber}', [BookingController::class, 'show'])->name('booking.select');
    Route::post('/book', [BookingController::class, 'store'])->name('booking.store');
    
    // Client Side Management
    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::put('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
    Route::put('/reservations/{reservation}/reschedule', [ReservationController::class, 'reschedule'])->name('reservations.reschedule');
    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
    
    // Light AI Suggestion
    Route::post('/ai/suggest', [AiController::class, 'suggest'])->name('ai.suggest');

    // Favorites
    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/barbers/{barber}/favorite', [FavoriteController::class, 'toggle'])->name('favorites.toggle');
});

// Payments & Checkout
Route::middleware(['auth'])->group(function () {
    Route::post('/checkout/{reservation}', [PaymentController::class, 'checkout'])->name('payment.checkout');
    Route::get('/payment/success', [PaymentController::class, 'success'])->name('payment.success');
    Route::get('/payment/cancel', function () {
        return redirect()->route('dashboard')->with('error', 'Payment cancelled.');
    })->name('payment.cancel');
});

// Admin routes (Protected)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
});

// Barber routes (Protected)
Route::middleware(['auth', 'role:barber'])->prefix('barber')->group(function () {
    Route::get('/dashboard', [BarberDashboardController::class, 'index'])->name('barber.dashboard');
    Route::get('/schedule', [BarberDashboardController::class, 'schedule'])->name('barber.schedule');
    Route::put('/schedule', [BarberDashboardController::class, 'updateSchedule'])->name('barber.schedule.update');
    Route::get('/reservations', [BarberDashboardController::class, 'reservations'])->name('barber.reservations');
    Route::get('/calendar', [BarberDashboardController::class, 'calendar'])->name('barber.calendar');
    Route::put('/reservations/{reservation}/confirm', [ReservationController::class, 'confirm'])->name('barber.reservations.confirm');
});

// Utility
Route::get('/health', function () {
    return response()->json(['status' => 'healthy', 'timestamp' => now()]);
});

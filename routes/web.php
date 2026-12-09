<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\MotorcycleController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicBookingController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

// Public site
Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/fleet/{motorcycle}', [PublicSiteController::class, 'show'])->name('fleet.show');
Route::post('/fleet/{motorcycle}/book', [PublicBookingController::class, 'store'])->middleware('throttle:public-booking')->name('fleet.book');
Route::get('/booking/{reservation}', [PublicBookingController::class, 'confirmed'])->middleware('signed')->name('booking.confirmed');

// Staff sign-in (no public registration)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

// Staff area
Route::middleware(['auth', 'active'])->prefix('admin')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::resource('motorcycles', MotorcycleController::class);
    Route::post('/motorcycles/{motorcycle}/retire', [MotorcycleController::class, 'retire'])->name('motorcycles.retire');
    Route::post('/motorcycles/{motorcycle}/reinstate', [MotorcycleController::class, 'reinstate'])->name('motorcycles.reinstate');

    Route::get('/customers/search', [CustomerController::class, 'search'])->name('customers.search');
    Route::resource('customers', CustomerController::class);

    Route::resource('reservations', ReservationController::class)->only(['index', 'create', 'store', 'show']);
    Route::controller(ReservationController::class)->prefix('reservations/{reservation}')->name('reservations.')->group(function () {
        Route::post('/confirm', 'confirm')->name('confirm');
        Route::post('/cancel', 'cancel')->name('cancel');
        Route::post('/check-out', 'checkOut')->name('check-out');
        Route::post('/return', 'return')->name('return');
        Route::post('/no-show', 'noShow')->name('no-show');
    });

    Route::post('/reservations/{reservation}/payments', [PaymentController::class, 'store'])->name('reservations.payments.store');
    Route::post('/reservations/{reservation}/refunds', [PaymentController::class, 'refund'])->name('reservations.refunds.store');
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');

    Route::get('/reports', ReportController::class)->name('reports.index');

    Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
    Route::post('/motorcycles/{motorcycle}/maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store');
    Route::post('/maintenance/{maintenanceLog}/complete', [MaintenanceController::class, 'complete'])->name('maintenance.complete');

    // Admin only
    Route::middleware('role:admin')->group(function () {
        Route::resource('staff', StaffController::class)->parameters(['staff' => 'user'])->except(['show', 'destroy']);
        Route::controller(StaffController::class)->prefix('staff/{user}')->name('staff.')->group(function () {
            Route::post('/deactivate', 'deactivate')->name('deactivate');
            Route::post('/reactivate', 'reactivate')->name('reactivate');
            Route::post('/password', 'password')->name('password');
        });
    });
});

<?php

declare(strict_types=1);

use App\Http\Controllers\Bank\AuthController;
use App\Http\Controllers\Bank\BloodRequestController;
use App\Http\Controllers\Bank\BookingController;
use App\Http\Controllers\Bank\ContactController;
use App\Http\Controllers\Bank\DashboardController;
use App\Http\Controllers\Bank\InventoryController;
use App\Http\Controllers\Bank\LiveStatusController;
use App\Http\Controllers\Bank\NotificationController;
use App\Http\Controllers\Bank\PatientController;
use App\Http\Controllers\Bank\PricingController;
use App\Http\Controllers\Bank\ProfileController;
use App\Http\Controllers\Bank\ReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('bank')->middleware('web')->group(function (): void {
    // Guest / Auth
    Route::get('/login', [AuthController::class, 'showLogin'])->name('bank.login');
    Route::get('/login.html', fn () => redirect()->route('bank.login'));
    Route::post('/login', [AuthController::class, 'login'])->name('bank.login.submit');

    // Authenticated Blood Bank routes
    Route::middleware('bank')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('bank.logout');
        Route::get('/', fn () => redirect()->route('bank.dashboard'))->name('bank.index');

        // Overview & Analytics
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('bank.dashboard');
        Route::get('/live-status', [LiveStatusController::class, 'index'])->name('bank.live-status');

        // Inventory
        Route::get('/inventory', [InventoryController::class, 'index'])->name('bank.inventory');
        Route::post('/inventory/update', [InventoryController::class, 'update'])->name('bank.inventory.update');
        Route::post('/inventory/batch', [InventoryController::class, 'batch'])->name('bank.inventory.batch');

        // Incoming Broadcast Requests & Offers
        Route::get('/requests', [BloodRequestController::class, 'index'])->name('bank.requests');
        Route::post('/requests/{bloodRequest}/offer', [BloodRequestController::class, 'offer'])
            ->name('bank.requests.offer');
        Route::post('/requests/{bloodRequest}/decline', [BloodRequestController::class, 'decline'])
            ->name('bank.requests.decline');
        Route::post('/requests/{bloodRequest}/withdraw', [BloodRequestController::class, 'withdraw'])
            ->name('bank.requests.withdraw');

        // Bookings & Blind Ratings (bank -> patient)
        Route::get('/bookings', [BookingController::class, 'index'])->name('bank.bookings');
        Route::post('/bookings/{booking}/status', [BookingController::class, 'updateStatus'])
            ->name('bank.bookings.status');
        Route::post('/bookings/{booking}/rate', [BookingController::class, 'rate'])->name('bank.bookings.rate');

        // Registered Patients
        Route::get('/patients', [PatientController::class, 'index'])->name('bank.patients');
        Route::get('/patients/export', [PatientController::class, 'exportCsv'])->name('bank.patients.export');

        // Detailed Reports
        Route::get('/reports', [ReportController::class, 'index'])->name('bank.reports');
        Route::get('/reports/export', [ReportController::class, 'exportCsv'])->name('bank.reports.export');

        // Pricing & Terms (3 tabs)
        Route::get('/pricing', [PricingController::class, 'index'])->name('bank.pricing');
        Route::post('/pricing/tiers', [PricingController::class, 'saveTiers'])->name('bank.pricing.tiers');
        Route::post('/pricing/presets', [PricingController::class, 'savePresets'])->name('bank.pricing.presets');
        Route::delete('/pricing/presets/{presetId}', [PricingController::class, 'deletePreset'])
            ->name('bank.pricing.presets.delete');
        Route::post('/pricing/rules', [PricingController::class, 'saveTypeRules'])->name('bank.pricing.rules');
        Route::post('/pricing/type-prices', [PricingController::class, 'saveTypePrices'])
            ->name('bank.pricing.type-prices');

        // Profile & Coverage (2 tabs)
        Route::get('/profile', [ProfileController::class, 'index'])->name('bank.profile');
        Route::post('/profile/info', [ProfileController::class, 'updateInfo'])->name('bank.profile.info');
        Route::post('/profile/coverage', [ProfileController::class, 'updateCoverage'])
            ->name('bank.profile.coverage');

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index'])->name('bank.notifications');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
            ->name('bank.notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])
            ->name('bank.notifications.read-all');

        // Support Contact
        Route::get('/contact', [ContactController::class, 'index'])->name('bank.contact');
        Route::post('/contact', [ContactController::class, 'store'])->name('bank.contact.store');
    });
});

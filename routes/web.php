<?php

declare(strict_types=1);

use App\Http\Controllers\Site\AccountController;
use App\Http\Controllers\Site\AuthController;
use App\Http\Controllers\Site\BloodRequestController;
use App\Http\Controllers\Site\BookingController;
use App\Http\Controllers\Site\ContactController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\MyOrdersController;
use App\Http\Controllers\Site\PatientDocumentController;
use App\Http\Controllers\Site\RatingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Website (Client Portal) Routes
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/index.html', fn () => redirect()->route('home'));
Route::get('/search-banks', [HomeController::class, 'searchBanks'])->name('site.search-banks');

// Contact Us
Route::get('/contact', [ContactController::class, 'index'])->name('site.contact');
Route::get('/contact.html', fn () => redirect()->route('site.contact'));
Route::post('/contact-messages', [ContactController::class, 'store'])->name('site.contact.store');

// Direct Mixed Booking
Route::get('/booking', [BookingController::class, 'create'])->name('site.booking');
Route::get('/booking.html', fn () => redirect()->route('site.booking'));
Route::post('/bookings', [BookingController::class, 'store'])->name('site.booking.store');

// Uber-like Broadcast Requests & Offers
Route::get('/request', [BloodRequestController::class, 'index'])->name('site.request');
Route::get('/request.html', fn () => redirect()->route('site.request'));
Route::get('/requests/{code}/offers', [BloodRequestController::class, 'liveOffers'])->name('site.request.offers');
Route::post('/requests', [BloodRequestController::class, 'store'])->name('site.request.store');
Route::post('/requests/select-offer', [BloodRequestController::class, 'selectOffer'])->name('site.request.select-offer');

// Customer Orders Tracking (Works for both Guests & Logged-in Patients)
Route::get('/my-orders', [MyOrdersController::class, 'index'])->name('site.my-orders');
Route::get('/my-orders/live', [MyOrdersController::class, 'live'])->name('site.my-orders.live');
Route::post('/my-orders/lookup', [MyOrdersController::class, 'lookup'])->name('site.my-orders.lookup');

// Optional Patient Account & Auth
Route::get('/account', [AccountController::class, 'index'])->name('site.account');
Route::get('/account.html', fn () => redirect()->route('site.account'));
Route::post('/account/login', [AuthController::class, 'login'])->name('site.login');
Route::post('/account/register', [AuthController::class, 'register'])->name('site.register');

Route::middleware('patient')->group(function (): void {
    Route::post('/account/logout', [AuthController::class, 'logout'])->name('site.logout');
    Route::post('/account/profile', [AccountController::class, 'updateProfile'])->name('site.account.update');
    Route::post('/account/documents', [PatientDocumentController::class, 'store'])->name('site.documents.store');
    Route::delete('/account/documents/{slot}', [PatientDocumentController::class, 'destroy'])
        ->where('slot', 'id|report')
        ->name('site.documents.destroy');
    Route::post('/bookings/{booking}/rate', [RatingController::class, 'store'])->name('site.booking.rate');
});

/*
|--------------------------------------------------------------------------
| Blood Bank Portal Routes
|--------------------------------------------------------------------------
*/
require __DIR__ . '/bank.php';

/*
|--------------------------------------------------------------------------
| Admin Dashboard Routes
|--------------------------------------------------------------------------
*/
require __DIR__ . '/admin.php';

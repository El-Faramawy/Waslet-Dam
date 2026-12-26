<?php

declare(strict_types=1);

use App\Http\Controllers\Site\ContactController;
use App\Http\Controllers\Site\PageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Website (Client Portal) Routes
|--------------------------------------------------------------------------
*/
Route::get('/', [PageController::class, 'site'])->defaults('page', 'index')->name('home');
Route::get('/index.html', fn () => redirect()->route('home'));
Route::get('/{page}.html', [PageController::class, 'site'])
    ->where('page', 'index|booking|request|account|contact|login|dashboard');
Route::get('/{page}', [PageController::class, 'site'])
    ->where('page', 'booking|request|account|contact')
    ->name('site.page');

Route::post('/contact-messages', [ContactController::class, 'store'])->name('site.contact.store');

/*
|--------------------------------------------------------------------------
| Blood Bank Portal Routes
|--------------------------------------------------------------------------
*/
Route::prefix('bank')->group(function (): void {
    Route::get('/', fn () => redirect('/bank/dashboard.html'))->name('bank.index');
    Route::get('/{page}.html', [PageController::class, 'bank'])
        ->where('page', 'login|dashboard|inventory|requests|bookings|patients|reports|pricing|profile|notifications|contact');
    Route::get('/{page}', [PageController::class, 'bank'])
        ->where('page', 'login|dashboard|inventory|requests|bookings|patients|reports|pricing|profile|notifications|contact')
        ->name('bank.page');
});

/*
|--------------------------------------------------------------------------
| Admin Dashboard Routes
|--------------------------------------------------------------------------
*/
require __DIR__.'/admin.php';

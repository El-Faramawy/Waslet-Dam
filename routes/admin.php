<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->middleware('web')->namespace('App\Http\Controllers\Admin')->group(function (): void {
    Route::get('login', 'AuthController@index')->name('login');
    Route::post('post_login', 'AuthController@login')->name('admin.post_login');

    // Authenticated admin routes
    Route::group(['middleware' => ['admin']], function (): void {
        Route::get('logout', 'AuthController@logout')->name('admin.logout');

        Route::get('/', 'HomeController@index')->name('/');
        Route::get('home', 'HomeController@index')->name('admin.home');

        // Profile
        Route::get('admin_profile', 'ProfileController@index')->name('admin_profile');
        Route::post('update-profile', 'ProfileController@update')->name('admin_profile.update');

        // Admins
        Route::resource('admins', 'AdminController');
        Route::post('multi_delete_admins', 'AdminController@multiDelete')->name('admins.multiDelete');

        // Cities (Egypt Governorates)
        Route::resource('cities', 'CityController');
        Route::post('multi_delete_cities', 'CityController@multiDelete')->name('cities.multiDelete');

        // Contact Messages
        Route::resource('contact-messages', 'ContactMessageController')->except(['create', 'store', 'show']);
        Route::post('contact-messages/{contact_message}/toggle-read', 'ContactMessageController@toggleRead')->name('contact-messages.toggleRead');
        Route::post('multi_delete_contact_messages', 'ContactMessageController@multiDelete')->name('contact-messages.multiDelete');

        // Settings
        Route::resource('settings', 'SettingController')->only(['index', 'update']);

        // Maintenance route (authenticated admin + local environment only)
        if (app()->environment('local')) {
            Route::get('/clear-cache', function (): string {
                Artisan::call('optimize:clear');
                Artisan::call('cache:clear');
                Artisan::call('config:clear');
                Artisan::call('view:clear');

                return '<h1>Cache cleared</h1>';
            })->name('admin.clear-cache');
        }
    });

    Route::fallback(function () {
        return redirect()->route('admin.home');
    });
});

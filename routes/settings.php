<?php

use App\Http\Controllers\Settings\ApiTokenController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::controller(ProfileController::class)->prefix('settings/profile')->name('profile.')->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::patch('/', 'update')->name('update');
        Route::delete('/', 'destroy')->name('destroy');
    });

    Route::middleware(['verified', 'throttle:20,1'])->controller(ApiTokenController::class)->prefix('settings/tokens')->name('tokens.')->group(function () {
        Route::post('/', 'store')->name('store');
        Route::delete('{token}', 'destroy')->whereNumber('token')->name('destroy');
    });

    Route::put('password', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

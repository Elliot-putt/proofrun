<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HowItWorksController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('welcome');
Route::get('how-it-works', HowItWorksController::class)->name('how-it-works');

Route::get('dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

require __DIR__.'/auth.php';
require __DIR__.'/settings.php';
require __DIR__.'/proofrun.php';

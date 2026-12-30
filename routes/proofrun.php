<?php

use App\Http\Controllers\AiConnectionController;
use App\Http\Controllers\Auth\GitHubController;
use App\Http\Controllers\CloudflareController;
use App\Http\Controllers\ConnectionController;
use App\Http\Controllers\GitHubAppController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectCredentialController;
use App\Http\Controllers\RunController;
use Illuminate\Support\Facades\Route;

Route::get('auth/github', [GitHubController::class, 'redirect'])->name('github.redirect');
Route::get('auth/github/callback', [GitHubController::class, 'callback'])->name('github.callback');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('auth/github/{account}', [GitHubController::class, 'disconnect'])->name('github.disconnect');
    Route::get('setup/github-app', [GitHubAppController::class, 'create'])->name('github-app.create');
    Route::get('setup/github-app/callback', [GitHubAppController::class, 'callback'])->name('github-app.callback');

    Route::get('connections', ConnectionController::class)->name('connections.index');
    Route::get('connections/cloudflare/redirect', [CloudflareController::class, 'redirect'])->name('cloudflare.redirect');
    Route::get('connections/cloudflare/callback', [CloudflareController::class, 'callback'])->name('cloudflare.callback');
    Route::post('connections/cloudflare', [CloudflareController::class, 'store'])->middleware('throttle:6,1')->name('cloudflare.store');
    Route::put('connections/cloudflare/account', [CloudflareController::class, 'account'])->name('cloudflare.account');
    Route::post('connections/cloudflare/deploy', [CloudflareController::class, 'deploy'])->middleware('throttle:6,1')->name('cloudflare.deploy');
    Route::delete('connections/cloudflare', [CloudflareController::class, 'destroy'])->name('cloudflare.destroy');
    Route::get('connections/ai/models/{provider}', [AiConnectionController::class, 'models'])->name('ai.models');
    Route::post('connections/ai', [AiConnectionController::class, 'store'])->name('ai.store');
    Route::delete('connections/ai/{connection}', [AiConnectionController::class, 'destroy'])->name('ai.destroy');

    Route::resource('projects', ProjectController::class)->except('edit');
    Route::post('projects/{project}/token', [ProjectController::class, 'rotateToken'])->name('projects.token');
    Route::post('projects/{project}/credentials', [ProjectCredentialController::class, 'store'])->name('projects.credentials.store');
    Route::delete('projects/{project}/credentials/{credential}', [ProjectCredentialController::class, 'destroy'])->name('projects.credentials.destroy');
    Route::post('projects/{project}/runs', [RunController::class, 'store'])->name('projects.runs.store');
    Route::get('runs', [RunController::class, 'index'])->name('runs.index');
    Route::get('runs/{run}/transcript', [RunController::class, 'transcript'])->name('runs.transcript');
    Route::get('runs/{run}', [RunController::class, 'show'])->name('runs.show');
    Route::post('runs/{run}/deployed', [RunController::class, 'deploy'])->name('runs.deployed');
    Route::get('runs/{run}/screenshots/{name}', [RunController::class, 'screenshot'])->name('runs.screenshot');
});

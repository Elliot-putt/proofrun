<?php

use App\Http\Controllers\Api\DeploymentController;
use App\Http\Controllers\Api\RunController;
use App\Http\Controllers\Webhooks\GitHubWebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware('deploy-token')->name('api.')->group(function () {
    Route::post('deployments', [DeploymentController::class, 'store'])->middleware('throttle:60,1')->name('deployments.store');
    Route::get('runs/{run}', [RunController::class, 'show'])->middleware('throttle:120,1')->name('runs.show');
});

Route::post('webhooks/github', GitHubWebhookController::class)->middleware('github.signature')->name('webhooks.github');

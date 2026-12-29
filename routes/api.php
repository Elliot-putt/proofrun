<?php

use App\Http\Controllers\Api\DeploymentController;
use App\Http\Controllers\Webhooks\GitHubWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('deployments', [DeploymentController::class, 'store'])->middleware('throttle:60,1')->name('api.deployments.store');
Route::get('runs/{run}', [DeploymentController::class, 'show'])->middleware('throttle:120,1')->name('api.runs.show');
Route::post('webhooks/github', GitHubWebhookController::class)->name('webhooks.github');

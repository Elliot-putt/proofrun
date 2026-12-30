<?php

use App\Http\Controllers\Api\DeploymentController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\RunController;
use App\Http\Controllers\Api\RunReleaseController;
use App\Http\Controllers\Runs\RunTranscriptController;
use App\Http\Controllers\Webhooks\GitHubWebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->name('api.')->group(function () {
    Route::post('deployments', [DeploymentController::class, 'store'])
        ->middleware(['abilities:deploy', 'deploy-token', 'throttle:60,1'])
        ->name('deployments.store');

    Route::get('runs/{run}', [RunController::class, 'show'])
        ->middleware(['ability:deploy,runs:read', 'can:view,run', 'throttle:120,1'])
        ->name('runs.show');

    Route::middleware('throttle:120,1')->group(function () {
        Route::get('projects', [ProjectController::class, 'index'])->middleware('abilities:projects:read')->name('projects.index');

        Route::middleware('abilities:runs:read')->group(function () {
            Route::get('runs', [RunController::class, 'index'])->name('runs.index');
            Route::get('runs/{run}/transcript', RunTranscriptController::class)->middleware('can:manage,run')->name('runs.transcript');
        });
    });

    Route::middleware(['abilities:runs:write', 'throttle:10,1'])->group(function () {
        Route::post('projects/{project}/runs', [RunController::class, 'store'])->middleware('can:manage,project')->name('projects.runs.store');
        Route::post('runs/{run}/release', [RunReleaseController::class, 'store'])->middleware('can:manage,run')->name('runs.release');
    });
});

Route::post('webhooks/github', GitHubWebhookController::class)->middleware('github.signature')->name('webhooks.github');

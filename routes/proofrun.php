<?php

use App\Http\Controllers\Connections\AiConnectionController;
use App\Http\Controllers\Connections\AiModelController;
use App\Http\Controllers\Connections\CloudflareAccountController;
use App\Http\Controllers\Connections\CloudflareConnectionController;
use App\Http\Controllers\Connections\CloudflareOAuthController;
use App\Http\Controllers\Connections\ConnectionController;
use App\Http\Controllers\Connections\RunnerDeploymentController;
use App\Http\Controllers\Connections\SlackConnectionController;
use App\Http\Controllers\GitHub\GitHubAccountController;
use App\Http\Controllers\GitHub\GitHubAppController;
use App\Http\Controllers\GitHub\GitHubAuthController;
use App\Http\Controllers\Projects\CredentialController;
use App\Http\Controllers\Projects\DeployTokenController;
use App\Http\Controllers\Projects\InstructionDraftController;
use App\Http\Controllers\Projects\ProjectController;
use App\Http\Controllers\Projects\ProjectRunController;
use App\Http\Controllers\Runs\FixController;
use App\Http\Controllers\Runs\RunController;
use App\Http\Controllers\Runs\RunFixController;
use App\Http\Controllers\Runs\RunReleaseController;
use App\Http\Controllers\Runs\RunScreenshotController;
use App\Http\Controllers\Runs\RunTranscriptController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth/github')->name('github.')->controller(GitHubAuthController::class)->group(function () {
    Route::get('/', 'create')->name('redirect');
    Route::get('callback', 'store')->name('callback');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('auth/github/{account}', [GitHubAccountController::class, 'destroy'])->can('delete', 'account')->name('github.disconnect');

    Route::prefix('setup/github-app')->name('github-app.')->controller(GitHubAppController::class)->group(function () {
        Route::get('/', 'create')->can('setup-github-app')->name('create');
        Route::get('callback', 'store')->name('callback');
    });

    Route::prefix('connections')->name('connections.')->group(function () {
        Route::get('/', ConnectionController::class)->name('index');

        Route::prefix('cloudflare')->name('cloudflare.')->group(function () {
            Route::get('redirect', [CloudflareOAuthController::class, 'create'])->name('redirect');
            Route::get('callback', [CloudflareOAuthController::class, 'store'])->name('callback');
            Route::post('/', [CloudflareConnectionController::class, 'store'])->middleware('throttle:6,1')->name('store');

            Route::delete('/', [CloudflareConnectionController::class, 'destroy'])->name('destroy');

            Route::middleware('cloudflare.connected')->group(function () {
                Route::put('account', [CloudflareAccountController::class, 'update'])->name('account.update');
                Route::post('deploy', [RunnerDeploymentController::class, 'store'])->middleware('throttle:6,1')->name('runner.store');
            });
        });

        Route::prefix('slack')->name('slack.')->controller(SlackConnectionController::class)->group(function () {
            Route::post('/', 'store')->middleware('throttle:6,1')->name('store');
            Route::delete('/', 'destroy')->name('destroy');
        });

        Route::prefix('ai')->name('ai.')->group(function () {
            Route::get('models/{provider}', AiModelController::class)->name('models.index');
            Route::post('/', [AiConnectionController::class, 'store'])->middleware('throttle:20,1')->name('store');
            Route::delete('{connection}', [AiConnectionController::class, 'destroy'])->can('delete', 'connection')->name('destroy');
        });
    });

    Route::resource('projects', ProjectController::class)->only(['index', 'create', 'store']);

    Route::middleware('can:manage,project')->group(function () {
        Route::resource('projects', ProjectController::class)->only(['show', 'update', 'destroy']);

        Route::prefix('projects/{project}')->name('projects.')->scopeBindings()->group(function () {
            Route::post('instructions', [InstructionDraftController::class, 'store'])->middleware('throttle:6,1')->name('instructions.store');
            Route::delete('instructions', [InstructionDraftController::class, 'destroy'])->name('instructions.destroy');
            Route::post('token', [DeployTokenController::class, 'store'])->middleware('throttle:10,1')->name('deploy-token.store');
            Route::post('credentials', [CredentialController::class, 'store'])->middleware('throttle:20,1')->name('credentials.store');
            Route::put('credentials/{credential}', [CredentialController::class, 'update'])->middleware('throttle:20,1')->name('credentials.update');
            Route::delete('credentials/{credential}', [CredentialController::class, 'destroy'])->name('credentials.destroy');
            Route::post('runs', [ProjectRunController::class, 'store'])->middleware('throttle:20,1')->name('runs.store');
        });
    });

    Route::get('fixes', FixController::class)->name('fixes.index');

    Route::get('runs', [RunController::class, 'index'])->name('runs.index');

    Route::prefix('runs/{run}')->name('runs.')->middleware('can:manage,run')->group(function () {
        Route::get('/', [RunController::class, 'show'])->name('show');
        Route::get('transcript', RunTranscriptController::class)->name('transcript');
        Route::get('screenshots/{name}', RunScreenshotController::class)->name('screenshots.show');
        Route::post('fix', [RunFixController::class, 'store'])->middleware('throttle:6,1')->name('fix.store');
        Route::post('deployed', [RunReleaseController::class, 'store'])->name('release');
    });
});

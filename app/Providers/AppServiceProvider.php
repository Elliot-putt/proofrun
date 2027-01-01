<?php

namespace App\Providers;

use App\Actions\Seo\DescribePage;
use App\Integrations\GitHub\GitHubAppCredentials;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as Page;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
        Model::preventAccessingMissingAttributes(! $this->app->isProduction());

        if (filled($proxies = config('proofrun.trusted_proxies'))) {
            TrustProxies::at($proxies === '*' ? '*' : Str::of($proxies)->explode(',')->map(fn (string $proxy) => trim($proxy))->all());
        }

        View::composer('app', fn (Page $view) => $view->with('seo', $this->app->make(DescribePage::class)->handle(request())));

        Gate::define('setup-github-app', fn (User $user) => $this->maySetUpGitHubApp($user));
    }

    private function maySetUpGitHubApp(User $user): bool
    {
        if ($this->app->make(GitHubAppCredentials::class)->configured()) {
            return false;
        }

        return filled(config('proofrun.admin_email'))
            ? $user->isAdministrator()
            : $this->app->isLocal() && $user->id === User::query()->min('id');
    }
}

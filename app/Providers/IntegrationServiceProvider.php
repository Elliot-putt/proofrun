<?php

namespace App\Providers;

use App\Contracts\CloudflareApi;
use App\Contracts\GitHubApi;
use App\Contracts\ModelCatalogue;
use App\Contracts\Runner;
use App\Contracts\SlackApi;
use App\Integrations\Ai\ModelsDevCatalogue;
use App\Integrations\Cloudflare\HttpCloudflareApi;
use App\Integrations\GitHub\HttpGitHubApi;
use App\Integrations\Runner\HttpRunner;
use App\Integrations\Slack\HttpSlackApi;
use Illuminate\Support\ServiceProvider;

class IntegrationServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        GitHubApi::class => HttpGitHubApi::class,
        CloudflareApi::class => HttpCloudflareApi::class,
        Runner::class => HttpRunner::class,
        ModelCatalogue::class => ModelsDevCatalogue::class,
        SlackApi::class => HttpSlackApi::class,
    ];
}

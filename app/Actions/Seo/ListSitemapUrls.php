<?php

namespace App\Actions\Seo;

use App\Services\Seo\SiteUrl;
use Illuminate\Support\Facades\Route;

class ListSitemapUrls
{
    public function __construct(private readonly SiteUrl $site)
    {
    }

    /** @return list<string> */
    public function handle(): array
    {
        return collect(config('seo.pages'))
            ->filter(fn (array $page, string $route) => ($page['index'] ?? false) && Route::has($route))
            ->keys()
            ->map(fn (string $route) => $this->site->to(route($route, absolute: false)))
            ->values()
            ->all();
    }
}

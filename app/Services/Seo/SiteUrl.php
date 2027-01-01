<?php

namespace App\Services\Seo;

class SiteUrl
{
    /** Builds an absolute address from APP_URL, so every host the app answers on names the same page. */
    public function to(string $path = ''): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }
}

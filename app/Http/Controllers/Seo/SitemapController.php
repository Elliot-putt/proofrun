<?php

namespace App\Http\Controllers\Seo;

use App\Actions\Seo\ListSitemapUrls;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(ListSitemapUrls $urls): Response
    {
        return response()
            ->view('seo.sitemap', ['urls' => $urls->handle()])
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}

<?php

namespace App\Http\Controllers\Seo;

use App\Http\Controllers\Controller;
use App\Services\Seo\SiteUrl;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    public function __invoke(SiteUrl $site): Response
    {
        return response()
            ->view('seo.robots', ['sitemap' => $site->to('sitemap.xml')])
            ->header('Content-Type', 'text/plain; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}

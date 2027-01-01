<?php

namespace App\Http\Controllers;

use App\Data\Seo\FaqData;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class WelcomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Welcome', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'faq' => FaqData::collect(config('seo.faq')),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Runs;

use App\Actions\Fixes\ListFixes;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FixController extends Controller
{
    public function __invoke(Request $request, ListFixes $fixes): Response
    {
        return Inertia::render('Fixes/Index', ['fixes' => $fixes->handle($request->user())]);
    }
}

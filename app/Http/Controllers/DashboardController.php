<?php

namespace App\Http\Controllers;

use App\Actions\Dashboard\BuildDashboard;
use App\Actions\Dashboard\CheckSetup;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CheckSetup $setup, BuildDashboard $dashboard): Response
    {
        return Inertia::render('Dashboard', [
            'setup' => $setup->handle($request->user()),
            'dashboard' => fn () => $dashboard->handle($request->user()),
        ]);
    }
}

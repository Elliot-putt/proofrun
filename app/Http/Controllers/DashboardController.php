<?php

namespace App\Http\Controllers;

use App\Services\Dashboard\RunDashboard;
use App\Services\Runner\RunnerEndpoint;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, RunDashboard $dashboard): Response
    {
        $user = $request->user();

        return Inertia::render('Dashboard', [
            'setup' => [
                'github' => $user->githubAccounts()->exists(),
                'ai' => $user->aiConnections()->exists(),
                'runner' => RunnerEndpoint::for($user) !== null,
                'project' => $user->projects()->exists(),
            ],
            'dashboard' => fn () => $dashboard->for($user),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\TestRun;
use App\Services\Runner\RunnerEndpoint;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $projectIds = $user->projects()->pluck('id');

        return Inertia::render('Dashboard', [
            'setup' => [
                'github' => $user->githubAccounts()->exists(),
                'ai' => $user->aiConnections()->exists(),
                'runner' => RunnerEndpoint::for($user) !== null,
                'project' => $projectIds->isNotEmpty(),
            ],
            'runs' => TestRun::query()
                ->with('project:id,name,public_id')
                ->whereIn('project_id', $projectIds)
                ->latest('id')
                ->limit(20)
                ->get()
                ->map(fn (TestRun $run) => RunPresenter::summary($run)),
        ]);
    }
}

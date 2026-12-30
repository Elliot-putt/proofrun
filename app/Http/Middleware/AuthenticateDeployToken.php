<?php

namespace App\Http\Middleware;

use App\Models\Project;
use App\Models\TestRun;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateDeployToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->bearerToken();
        $project = filled($token) ? Project::query()->firstWhere('deploy_token_hash', Project::hashToken($token)) : null;
        $run = $request->route('run');

        abort_if($project === null, 401, 'Unknown deploy token.');
        abort_unless($project->enabled, 409, 'This project is paused.');
        abort_if($run instanceof TestRun && $run->project_id !== $project->id, 404);

        $request->attributes->set('project', $project);

        return $next($request);
    }
}

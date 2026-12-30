<?php

namespace App\Http\Middleware;

use App\Models\Project;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeployToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $project = $request->user();

        abort_unless($project instanceof Project, 403, 'Use a project deploy token.');
        abort_unless($project->enabled, 409, 'This project is paused.');

        return $next($request);
    }
}

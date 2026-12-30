<?php

namespace App\Http\Controllers\Projects;

use App\Actions\Projects\RotateDeployToken;
use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;

class DeployTokenController extends Controller
{
    public function store(Project $project, RotateDeployToken $rotate): RedirectResponse
    {
        return back()->with('deployToken', $rotate->handle($project));
    }
}

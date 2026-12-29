<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectCredential;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProjectCredentialController extends Controller
{
    public function store(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('manage', $project);

        $project->credentials()->create($request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('project_credentials')->where('project_id', $project->id)],
            'username' => ['required', 'string', 'max:200'],
            'password' => ['required', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]));

        return back()->with('status', 'Account added.');
    }

    public function destroy(Project $project, ProjectCredential $credential): RedirectResponse
    {
        Gate::authorize('manage', $project);
        abort_unless($credential->project_id === $project->id, 404);

        $credential->delete();

        return back()->with('status', 'Account removed.');
    }
}

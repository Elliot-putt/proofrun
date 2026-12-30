<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\StoreCredentialRequest;
use App\Models\Project;
use App\Models\ProjectCredential;
use Illuminate\Http\RedirectResponse;

class CredentialController extends Controller
{
    public function store(StoreCredentialRequest $request, Project $project): RedirectResponse
    {
        $project->credentials()->create($request->validated());

        return back()->with('status', 'Account added.');
    }

    public function destroy(Project $project, ProjectCredential $credential): RedirectResponse
    {
        $credential->delete();

        return back()->with('status', 'Account removed.');
    }
}

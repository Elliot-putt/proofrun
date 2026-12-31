<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\StoreCredentialRequest;
use App\Http\Requests\Projects\UpdateCredentialRequest;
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

    public function update(UpdateCredentialRequest $request, Project $project, ProjectCredential $credential): RedirectResponse
    {
        $validated = $request->validated();

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $credential->update($validated);

        return back()->with('status', 'Account saved.');
    }

    public function destroy(Project $project, ProjectCredential $credential): RedirectResponse
    {
        $credential->delete();

        return back()->with('status', 'Account removed.');
    }
}

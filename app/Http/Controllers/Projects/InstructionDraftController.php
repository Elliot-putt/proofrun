<?php

namespace App\Http\Controllers\Projects;

use App\Actions\Projects\RequestInstructions;
use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;

class InstructionDraftController extends Controller
{
    public function store(Project $project, RequestInstructions $request): RedirectResponse
    {
        $request->handle($project);

        return back();
    }

    public function destroy(Project $project): RedirectResponse
    {
        $project->discardInstructionDraft();
        $project->save();

        return back();
    }
}

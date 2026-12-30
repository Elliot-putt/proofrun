<?php

namespace App\Actions\Projects;

use App\Enums\DraftStatus;
use App\Jobs\WriteInstructions;
use App\Models\Project;
use Illuminate\Validation\ValidationException;

readonly class RequestInstructions
{
    public function handle(Project $project): void
    {
        if ($project->preferredAiConnection() === null) {
            throw ValidationException::withMessages(['instructions' => 'Add an AI model first.']);
        }

        $project->update(['instructions_status' => DraftStatus::Writing, 'instructions_draft' => null, 'instructions_error' => null]);

        WriteInstructions::dispatch($project);
    }
}

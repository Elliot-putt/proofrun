<?php

namespace App\Actions\Projects;

use App\Ai\Agents\InstructionWriter;
use App\Enums\DraftStatus;
use App\Models\Project;
use App\Services\Ai\ModelProvider;
use App\Services\Instructions\RepositoryDigest;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

readonly class DraftInstructions
{
    public function __construct(
        private RepositoryDigest $digest,
        private ModelProvider $models,
    ) {
    }

    public function handle(Project $project): void
    {
        $connection = $project->preferredAiConnection();
        $prompt = View::make('prompts.instructions.repository', ['project' => $project, ...$this->digest->for($project)])->render();

        $response = InstructionWriter::make()->prompt($prompt, provider: $this->models->register($connection), model: $connection->model, timeout: 120);

        $project->update([
            'instructions_status' => DraftStatus::Ready,
            'instructions_draft' => Str::limit(trim($response->text), 9000, ''),
        ]);
    }
}

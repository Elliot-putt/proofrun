<?php

namespace App\Data\Projects;

use App\Enums\DraftStatus;
use App\Models\Project;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[MapOutputName(SnakeCaseMapper::class)]
class ProjectData extends Data
{
    public function __construct(
        public string $id,
        public string $name,
        public string $repository,
        public string $deployBranch,
        public string $appUrl,
        public ?string $instructions,
        public ?string $allowedHosts,
        public ?int $aiConnectionId,
        public bool $enabled,
        public bool $commentOnPullRequest,
        public ?DraftStatus $instructionsStatus,
        public ?string $instructionsDraft,
        public ?string $instructionsError,
        public ?string $slackChannel,
        public bool $autoFix,
    ) {
    }

    public static function fromModel(Project $project): self
    {
        return new self(
            id: $project->public_id,
            name: $project->name,
            repository: $project->repository,
            deployBranch: $project->deploy_branch,
            appUrl: $project->app_url,
            instructions: $project->instructions,
            allowedHosts: $project->allowed_hosts,
            aiConnectionId: $project->ai_connection_id,
            enabled: $project->enabled,
            commentOnPullRequest: $project->comment_on_pull_request,
            instructionsStatus: $project->instructions_status,
            instructionsDraft: $project->instructions_draft,
            instructionsError: $project->instructions_error,
            slackChannel: $project->slack_channel,
            autoFix: (bool) $project->auto_fix,
        );
    }
}

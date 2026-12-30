<?php

namespace App\Data\Projects;

use App\Models\Project;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ProjectListItemData extends Data
{
    public function __construct(
        public string $id,
        public string $name,
        public string $repository,
        public string $branch,
        public bool $enabled,
        public int $runs,
    ) {
    }

    public static function fromModel(Project $project): self
    {
        return new self(
            id: $project->public_id,
            name: $project->name,
            repository: $project->repository,
            branch: $project->deploy_branch,
            enabled: $project->enabled,
            runs: $project->runs_count,
        );
    }
}

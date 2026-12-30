<?php

namespace App\Data\Runs;

use App\Models\Project;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ProjectReferenceData extends Data
{
    public function __construct(
        public string $id,
        public string $name,
    ) {
    }

    public static function fromModel(Project $project): self
    {
        return new self($project->public_id, $project->name);
    }
}

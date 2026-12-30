<?php

namespace App\Actions\Projects;

use App\Enums\TokenAbility;
use App\Models\Project;

readonly class RotateDeployToken
{
    public function handle(Project $project): string
    {
        $project->tokens()->delete();

        return $project->createToken('deploy', [TokenAbility::Deploy->value])->plainTextToken;
    }
}

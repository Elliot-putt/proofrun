<?php

namespace App\Actions\Projects;

use App\Models\Project;

readonly class RotateDeployToken
{
    public function handle(Project $project): string
    {
        $token = Project::newDeployToken();

        $project->update(['deploy_token_hash' => Project::hashToken($token)]);

        return $token;
    }
}

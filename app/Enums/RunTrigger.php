<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum RunTrigger: string
{
    case Manual = 'manual';
    case Merge = 'merge';
    case DeployHook = 'deploy_hook';
    case GitHubDeployment = 'github_deployment';
}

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

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Run by hand',
            self::Merge => 'Merged pull request',
            self::DeployHook => 'Deploy hook',
            self::GitHubDeployment => 'GitHub deployment',
        };
    }
}

<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum TokenAbility: string
{
    case ReadProjects = 'projects:read';
    case ReadRuns = 'runs:read';
    case WriteRuns = 'runs:write';
    case Deploy = 'deploy';

    public function label(): string
    {
        return match ($this) {
            self::ReadProjects => 'See your projects',
            self::ReadRuns => 'Read runs and conversations',
            self::WriteRuns => 'Start and release runs',
            self::Deploy => 'Report deployments',
        };
    }

    /** @return list<self> */
    public static function forUsers(): array
    {
        return [self::ReadProjects, self::ReadRuns, self::WriteRuns];
    }
}

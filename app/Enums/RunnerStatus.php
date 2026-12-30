<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum RunnerStatus: string
{
    case NotDeployed = 'not_deployed';
    case Deploying = 'deploying';
    case Ready = 'ready';
    case Failed = 'failed';
}

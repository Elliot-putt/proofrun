<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum FixStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Opened = 'opened';
    case NoFix = 'no_fix';
    case Failed = 'failed';

    public function isFinished(): bool
    {
        return ! in_array($this, [self::Queued, self::Running], true);
    }
}

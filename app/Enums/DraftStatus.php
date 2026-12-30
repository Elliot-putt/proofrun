<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum DraftStatus: string
{
    case Writing = 'writing';
    case Ready = 'ready';
    case Failed = 'failed';
}

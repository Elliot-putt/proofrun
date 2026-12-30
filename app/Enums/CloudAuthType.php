<?php

namespace App\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum CloudAuthType: string
{
    case OAuth = 'oauth';
    case Token = 'token';
}

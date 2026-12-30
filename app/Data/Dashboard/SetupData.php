<?php

namespace App\Data\Dashboard;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class SetupData extends Data
{
    public function __construct(
        public bool $github,
        public bool $ai,
        public bool $runner,
        public bool $project,
    ) {
    }
}

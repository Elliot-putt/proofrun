<?php

namespace App\Data\Dashboard;

use App\Enums\RunStatus;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class StageData extends Data
{
    public function __construct(
        public RunStatus $status,
        public string $note,
        public int $day,
        public int $now,
    ) {
    }
}

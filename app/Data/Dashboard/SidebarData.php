<?php

namespace App\Data\Dashboard;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class SidebarData extends Data
{
    public function __construct(
        public int $running,
        public int $queued,
        public int $waiting,
        public int $failed,
        public bool $runner,
        public bool $model,
        public bool $github,
        public ?LatestRunData $latest,
    ) {
    }
}

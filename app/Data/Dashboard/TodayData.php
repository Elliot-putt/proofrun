<?php

namespace App\Data\Dashboard;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TodayData extends Data
{
    public function __construct(
        public int $deployed,
        public int $passed,
        public int $failed,
        public int $couldNotTest,
        public int $skipped,
    ) {
    }
}

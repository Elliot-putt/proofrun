<?php

namespace App\Data\Dashboard;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class HourData extends Data
{
    public function __construct(
        public string $hour,
        public int $passed,
        public int $failed,
        public int $other,
    ) {
    }
}

<?php

namespace App\Data\Runs;

use App\Models\RunEvent;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RunEventData extends Data
{
    /**
     * @param  string|int|float|array<string, mixed>|Optional|null  $input
     * @param  string|int|float|array<string, mixed>|Optional|null  $output
     */
    public function __construct(
        public int $seq,
        public string $kind,
        public string $at,
        public string|Optional|null $text,
        public string|Optional|null $tool,
        public string|Optional|null $status,
        public string|int|float|array|Optional|null $input,
        public string|int|float|array|Optional|null $output,
        public int|float|Optional|null $ms,
        public int|float|Optional|null $reasoning,
        public int|float|Optional|null $cached,
        public int|float|Optional|null $cost,
    ) {
    }

    public static function fromModel(RunEvent $event): self
    {
        return self::from([
            ...$event->payload,
            'seq' => $event->seq,
            'kind' => $event->kind,
            'at' => $event->created_at->toIso8601String(),
        ]);
    }
}

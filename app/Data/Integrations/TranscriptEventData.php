<?php

namespace App\Data\Integrations;

use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\Hidden;

#[Hidden]
class TranscriptEventData extends Data
{
    /** @param array<string, mixed> $payload */
    public function __construct(
        public int $seq,
        public string $kind,
        public CarbonImmutable $at,
        public array $payload,
    ) {
    }

    /** @param array<string, mixed> $event */
    public static function fromRunner(array $event): self
    {
        return new self(
            seq: (int) data_get($event, 'seq'),
            kind: Str::limit((string) data_get($event, 'kind'), 20, ''),
            at: CarbonImmutable::parse(data_get($event, 'at')),
            payload: collect(Arr::except($event, ['seq', 'at', 'kind']))
                ->take(config('proofrun.limits.transcript_fields'))
                ->map(fn (mixed $value) => self::capped($value))
                ->all(),
        );
    }

    private static function capped(mixed $value): mixed
    {
        $limit = config('proofrun.limits.transcript_text');

        return match (true) {
            is_string($value) => Str::limit($value, $limit, '…'),
            is_array($value) && Str::length((string) json_encode($value)) > $limit => Str::limit((string) json_encode($value), $limit, '…'),
            default => $value,
        };
    }
}

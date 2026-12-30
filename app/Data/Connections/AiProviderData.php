<?php

namespace App\Data\Connections;

use App\Enums\AiProvider;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class AiProviderData extends Data
{
    public function __construct(
        public AiProvider $value,
        public string $label,
        public bool $needsKey,
        public bool $needsRegion,
    ) {
    }

    public static function fromEnum(AiProvider $provider): self
    {
        return new self($provider, $provider->label(), $provider->needsKey(), $provider->needsRegion());
    }
}

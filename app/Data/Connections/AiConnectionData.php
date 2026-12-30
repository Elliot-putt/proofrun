<?php

namespace App\Data\Connections;

use App\Enums\AiProvider;
use App\Models\AiConnection;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class AiConnectionData extends Data
{
    public function __construct(
        public int $id,
        public AiProvider $provider,
        public string $label,
        public string $model,
    ) {
    }

    public static function fromModel(AiConnection $connection): self
    {
        return new self($connection->id, $connection->provider, $connection->provider->label(), $connection->model);
    }
}

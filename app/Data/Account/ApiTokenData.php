<?php

namespace App\Data\Account;

use Laravel\Sanctum\PersonalAccessToken;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ApiTokenData extends Data
{
    /** @param string[] $abilities */
    public function __construct(
        public int $id,
        public string $name,
        public array $abilities,
        public ?string $lastUsedAt,
        public string $createdAt,
    ) {
    }

    public static function fromModel(PersonalAccessToken $token): self
    {
        return new self(
            id: $token->id,
            name: $token->name,
            abilities: $token->abilities,
            lastUsedAt: $token->last_used_at?->toIso8601String(),
            createdAt: $token->created_at->toIso8601String(),
        );
    }
}

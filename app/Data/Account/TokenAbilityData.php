<?php

namespace App\Data\Account;

use App\Enums\TokenAbility;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TokenAbilityData extends Data
{
    public function __construct(
        public TokenAbility $value,
        public string $label,
    ) {
    }

    public static function fromEnum(TokenAbility $ability): self
    {
        return new self($ability, $ability->label());
    }
}

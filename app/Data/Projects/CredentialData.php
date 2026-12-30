<?php

namespace App\Data\Projects;

use App\Models\ProjectCredential;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CredentialData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $username,
        public ?string $notes,
    ) {
    }

    public static function fromModel(ProjectCredential $credential): self
    {
        return new self($credential->id, $credential->name, $credential->username, $credential->notes);
    }
}

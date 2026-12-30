<?php

namespace App\Data\Connections;

use App\Models\GitHubAccount;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class GitHubAccountData extends Data
{
    public function __construct(
        public int $id,
        public string $login,
    ) {
    }

    public static function fromModel(GitHubAccount $account): self
    {
        return new self($account->id, $account->login);
    }
}

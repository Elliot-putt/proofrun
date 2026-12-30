<?php

namespace App\Data\Integrations;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\Hidden;

#[Hidden]
class PullRequestData extends Data
{
    public function __construct(
        public string $title,
        public string $body,
        public ?string $mergeCommitSha,
        public bool $fromFork,
    ) {
    }

    /** @param array<string, mixed> $pullRequest */
    public static function fromGitHub(array $pullRequest): self
    {
        return new self(
            title: (string) data_get($pullRequest, 'title'),
            body: (string) data_get($pullRequest, 'body'),
            mergeCommitSha: data_get($pullRequest, 'merge_commit_sha'),
            fromFork: data_get($pullRequest, 'head.repo.full_name') !== data_get($pullRequest, 'base.repo.full_name'),
        );
    }
}

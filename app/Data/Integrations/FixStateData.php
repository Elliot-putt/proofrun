<?php

namespace App\Data\Integrations;

use Illuminate\Support\Str;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\Hidden;

#[Hidden]
class FixStateData extends Data
{
    private const MAX_FILES = 20;

    private const MAX_BYTES = 200 * 1024;

    private const PROTECTED = '#(^|/)(\.github|\.gitlab|\.circleci|\.buildkite|\.husky|\.githooks|\.git|\.devcontainer|\.vscode|bin|scripts)/|(^|/)(\.env[^/]*|\.gitlab-ci\.yml|\.gitmodules|\.npmrc|bitbucket-pipelines\.yml|azure-pipelines\.yml|Jenkinsfile|Dockerfile[^/]*|docker-compose[^/]*\.ya?ml|Makefile|justfile|Rakefile|Procfile|package\.json|composer\.json|[^/]*[.-]lock(\.[a-z]+)?|[^/]*\.lockb|go\.(mod|sum)|Gemfile|requirements[^/]*\.txt|pyproject\.toml|setup\.py|conftest\.py|phpunit\.xml[^/]*|[^/]*\.config\.[cm]?[jt]s|[^/]*\.(sh|bash|ps1))$#i';

    /**
     * @param  list<array{path: string, content: string|null}>  $changes
     * @param  list<TokenUsageData>  $usage
     */
    public function __construct(
        public string $status,
        public string $summary,
        public array $changes,
        public ?string $error,
        public array $usage = [],
    ) {
    }

    /**
     * The runner is not trusted: a change set with anything it should not hold is dropped whole.
     *
     * @param  array<string, mixed>  $state
     */
    public static function fromRunner(array $state): self
    {
        $given = collect(data_get($state, 'changes'));
        $changes = $given->filter(fn (mixed $change) => self::isSafe($change))
            ->map(fn (array $change) => ['path' => $change['path'], 'content' => $change['content']])
            ->values();
        $rejected = $changes->count() !== $given->count() || $changes->count() > self::MAX_FILES;
        $error = is_string(data_get($state, 'error')) ? $state['error'] : null;

        return new self(
            status: (string) data_get($state, 'status'),
            summary: Str::limit((string) data_get($state, 'result.summary'), config('proofrun.limits.text.summary'), ''),
            changes: $rejected ? [] : $changes->all(),
            error: $rejected ? 'The fix held files Proofrun will not commit.' : $error,
            usage: TokenUsageData::listFromRunner(data_get($state, 'usage')),
        );
    }

    public function isRunning(): bool
    {
        return $this->status === 'running';
    }

    private static function isSafe(mixed $change): bool
    {
        $path = data_get($change, 'path');
        $content = data_get($change, 'content');

        return is_string($path)
            && preg_match('#^(?!/)(?!.*(^|/)\.\.?(/|$))[^\x00-\x1f\\\\]{1,300}$#', $path) === 1
            && preg_match(self::PROTECTED, $path) === 0
            && ($content === null || (is_string($content) && strlen($content) <= self::MAX_BYTES));
    }
}

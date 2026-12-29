<?php

namespace App\Services\Testing;

use App\Models\Project;
use App\Models\TestRun;
use Illuminate\Support\Facades\View;

class PromptBuilder
{
    private const SECTIONS = ['01-role', '02-app', '03-change', '04-method', '05-safety', '06-output'];

    private const PATCH_BUDGET = 40000;

    private const PATCH_PER_FILE = 4000;

    public function system(Project $project): string
    {
        return trim(View::make('prompts.test-run.system', ['project' => $project, 'credentials' => $project->credentials])->render());
    }

    /**
     * @param  array<string, mixed>|null  $pullRequest
     * @param  list<array<string, mixed>>  $files
     */
    public function build(TestRun $run, ?array $pullRequest, array $files): string
    {
        $data = [
            'run' => $run,
            'project' => $run->project,
            'credentials' => $run->project->credentials,
            'pullRequest' => $pullRequest ? $this->safePullRequest($pullRequest) : null,
            'files' => array_map(fn (array $file) => [...$file, 'patch' => $file['patch'] === null ? null : $this->defuse($file['patch'])], $this->trimPatches($files)),
        ];

        return collect(self::SECTIONS)
            ->map(fn (string $section) => trim(View::make("prompts.test-run.{$section}", $data)->render()))
            ->implode("\n\n");
    }

    /**
     * @param  array<string, mixed>  $pullRequest
     * @return array{title: string, body: string}
     */
    private function safePullRequest(array $pullRequest): array
    {
        $fromFork = ($pullRequest['head']['repo']['full_name'] ?? null) !== ($pullRequest['base']['repo']['full_name'] ?? null);

        return [
            'title' => $fromFork ? '(withheld: the pull request comes from a fork)' : $this->defuse((string) ($pullRequest['title'] ?? '')),
            'body' => $fromFork ? '' : $this->defuse(mb_substr((string) ($pullRequest['body'] ?? ''), 0, 6000)),
        ];
    }

    private function defuse(string $text): string
    {
        return str_replace(['</pull_request>', '@'], ['', "@\u{200B}"], $text);
    }

    /**
     * @param  list<array<string, mixed>>  $files
     * @return list<array{filename: string, status: string, patch: ?string}>
     */
    private function trimPatches(array $files): array
    {
        $remaining = self::PATCH_BUDGET;

        return array_map(function (array $file) use (&$remaining) {
            $patch = mb_substr($file['patch'] ?? '', 0, min(self::PATCH_PER_FILE, max($remaining, 0)));
            $remaining -= mb_strlen($patch);

            return ['filename' => $file['filename'], 'status' => $file['status'] ?? 'modified', 'patch' => $patch ?: null];
        }, $files);
    }
}

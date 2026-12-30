<?php

namespace App\Services\Runs;

use App\Data\Integrations\PullRequestData;
use App\Data\Integrations\PullRequestFileData;
use App\Models\Project;
use App\Models\TestRun;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

class PromptBuilder
{
    private const SECTIONS = ['01-role', '02-app', '03-change', '04-method', '05-safety', '06-output'];

    private const PATCH_BUDGET = 40000;

    private const PATCH_PER_FILE = 4000;

    private const BODY_LENGTH = 6000;

    private const FILENAME_LENGTH = 200;

    private const WITHHELD = '(withheld: the pull request comes from a fork)';

    public function system(Project $project): string
    {
        return trim(View::make('prompts.test-run.system', ['project' => $project, 'credentials' => $project->credentials])->render());
    }

    /** @param Collection<int, PullRequestFileData> $files */
    public function build(TestRun $run, ?PullRequestData $pullRequest, Collection $files): string
    {
        $delimiter = 'pull_request_'.Str::lower(Str::random(16));

        $data = [
            'run' => $run,
            'project' => $run->project,
            'credentials' => $run->project->credentials,
            'delimiter' => $delimiter,
            'pullRequest' => $pullRequest ? $this->describe($pullRequest, $delimiter) : null,
            'files' => $pullRequest ? $this->files($pullRequest, $files, $delimiter) : [],
        ];

        return collect(self::SECTIONS)
            ->map(fn (string $section) => trim(View::make("prompts.test-run.{$section}", $data)->render()))
            ->implode("\n\n");
    }

    /** @return array{title: string, body: string} */
    private function describe(PullRequestData $pullRequest, string $delimiter): array
    {
        return [
            'title' => $pullRequest->fromFork ? self::WITHHELD : $this->defuse($pullRequest->title, $delimiter),
            'body' => $pullRequest->fromFork ? '' : $this->defuse(Str::limit($pullRequest->body, self::BODY_LENGTH, ''), $delimiter),
        ];
    }

    /**
     * @param  Collection<int, PullRequestFileData>  $files
     * @return list<array{filename: string, status: string, patch: string|null}>
     */
    private function files(PullRequestData $pullRequest, Collection $files, string $delimiter): array
    {
        $remaining = self::PATCH_BUDGET;

        return $files->map(function (PullRequestFileData $file) use ($pullRequest, $delimiter, &$remaining) {
            $patch = $pullRequest->fromFork
                ? ''
                : Str::limit((string) $file->patch, min(self::PATCH_PER_FILE, max($remaining, 0)), '');
            $remaining -= Str::length($patch);

            return [
                'filename' => $this->defuseLine($file->filename, $delimiter),
                'status' => $this->defuseLine($file->status, $delimiter),
                'patch' => $pullRequest->fromFork ? self::WITHHELD : (filled($patch) ? $this->defuse($patch, $delimiter) : null),
            ];
        })->values()->all();
    }

    private function defuse(string $text, string $delimiter): string
    {
        return Str::of($text)
            ->replace($delimiter, '', false)
            ->replace('@', "@\u{200B}")
            ->value();
    }

    private function defuseLine(string $text, string $delimiter): string
    {
        return Str::of($this->defuse($text, $delimiter))
            ->replace(['<', '>', '`'], '')
            ->squish()
            ->limit(self::FILENAME_LENGTH, '')
            ->value();
    }
}

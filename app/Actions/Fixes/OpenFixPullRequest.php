<?php

namespace App\Actions\Fixes;

use App\Contracts\GitHubApi;
use App\Enums\FixStatus;
use App\Models\FixAttempt;
use Illuminate\Support\Str;
use Throwable;

readonly class OpenFixPullRequest
{
    public function __construct(
        private GitHubApi $github,
        private FinishFix $finish,
    ) {
    }

    public function handle(FixAttempt $attempt): void
    {
        $run = $attempt->testRun;
        $branch = 'proofrun/fix-'.Str::lower($attempt->public_id);
        $body = "Proofrun wrote this after #{$run->pull_request_number} failed its post-deploy test. Nothing has run this code yet, so review it before merging.\n\n"
            .$this->plain((string) $attempt->summary)."\n\n[The failed run](".route('runs.show', $run).')';

        try {
            $pullRequest = $this->github->openPullRequest(
                $run->project,
                $attempt->base_sha,
                $branch,
                Str::limit('Fix: '.$this->plain((string) $run->pull_request_title), 120, ''),
                $body,
                $attempt->changes,
            );
        } catch (Throwable $exception) {
            $this->finish->handle($attempt, FixStatus::Failed, error: Str::limit($exception->getMessage(), 500));

            return;
        }

        $attempt->update(['branch' => $branch, 'pull_request_number' => $pullRequest['number'], 'pull_request_url' => $pullRequest['url']]);
        $this->finish->handle($attempt, FixStatus::Opened);
    }

    private function plain(string $text): string
    {
        return Str::of(strip_tags($text))->replace(['<', '>', '#'], '')->replace('@', "@\u{200B}")->squish()->value();
    }
}

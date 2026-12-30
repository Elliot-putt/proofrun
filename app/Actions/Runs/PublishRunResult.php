<?php

namespace App\Actions\Runs;

use App\Actions\Fixes\RequestFix;
use App\Contracts\GitHubApi;
use App\Enums\RunStatus;
use App\Models\TestRun;
use App\Services\Runs\ResultComment;
use Illuminate\Support\Str;

readonly class PublishRunResult
{
    public function __construct(
        private GitHubApi $github,
        private ResultComment $comment,
        private PostFailureToSlack $slack,
        private RequestFix $fix,
    ) {
    }

    public function handle(TestRun $run): void
    {
        $fixing = $run->project->auto_fix && rescue(fn () => $this->fix->handle($run)) !== null;

        if (! $fixing) {
            $this->slack->handle($run);
        }

        if ($run->pull_request_number === null) {
            return;
        }

        rescue(function () use ($run) {
            $project = $run->project;
            $label = 'proofrun: '.Str::replace('_', ' ', $run->status->value);

            $this->github->setResultLabel($project, $run->pull_request_number, $label);

            if ($project->comment_on_pull_request && $run->status !== RunStatus::Skipped) {
                $this->github->comment($project, $run->pull_request_number, $this->comment->for($run));
            }
        });
    }
}

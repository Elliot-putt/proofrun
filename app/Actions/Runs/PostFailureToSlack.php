<?php

namespace App\Actions\Runs;

use App\Enums\RunStatus;
use App\Models\TestRun;
use App\Notifications\RunFailed;
use Illuminate\Notifications\Slack\SlackRoute;
use Illuminate\Support\Facades\Notification;

readonly class PostFailureToSlack
{
    /** Posts once for each failed commit, to the project's own channel. */
    public function handle(TestRun $run): void
    {
        $project = $run->project;
        $connection = $project->user->slackConnection;

        if ($run->status !== RunStatus::Failed || $connection === null || blank($project->slack_channel) || $this->alreadyPosted($run)) {
            return;
        }

        rescue(function () use ($run, $project, $connection) {
            Notification::route('slack', SlackRoute::make($project->slack_channel, $connection->bot_token))->notifyNow(new RunFailed($run));

            $run->forceFill(['slack_posted_at' => now()])->save();
        });
    }

    private function alreadyPosted(TestRun $run): bool
    {
        return $run->slack_posted_at !== null || ($run->commit_sha !== null && $run->project->runs()
            ->where('commit_sha', $run->commit_sha)
            ->whereNotNull('slack_posted_at')
            ->exists());
    }
}

<?php

namespace App\Notifications;

use App\Models\TestRun;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Slack\SlackMessage;
use Illuminate\Support\Str;

class RunFailed extends Notification
{
    public function __construct(private readonly TestRun $run)
    {
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['slack'];
    }

    public function toSlack(object $notifiable): SlackMessage
    {
        return (new SlackMessage())->text($this->text());
    }

    public function text(): string
    {
        $run = $this->run;
        $name = $this->escape($run->pull_request_title ?? "{$run->project->name} smoke test");
        $title = $run->pull_request_number
            ? "<https://github.com/{$run->project->repository}/pull/{$run->pull_request_number}|{$name}>"
            : $name;
        $summary = $this->escape(Str::limit(Str::squish((string) $run->summary), 300));
        $report = '<'.route('runs.show', $run).'|Full report>';

        $fix = $run->fix?->pull_request_url ? " <{$run->fix->pull_request_url}|Draft fix to review>" : '';

        return "{$title} failed the post-deploy test: {$summary} {$report}{$fix}";
    }

    private function escape(string $text): string
    {
        return str_replace(['&', '<', '>', '|'], ['&amp;', '&lt;', '&gt;', '/'], $text);
    }
}

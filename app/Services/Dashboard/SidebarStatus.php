<?php

namespace App\Services\Dashboard;

use App\Enums\RunStatus;
use App\Models\TestRun;
use App\Models\User;
use App\Services\Runner\RunnerEndpoint;

class SidebarStatus
{
    /** @return array<string, mixed> */
    public function for(User $user): array
    {
        $runs = fn () => TestRun::query()->whereIn('project_id', $user->projects()->select('id'));
        $counts = $runs()
            ->whereIn('status', [RunStatus::Running, RunStatus::Queued, RunStatus::AwaitingDeploy])
            ->get(['status'])
            ->countBy(fn (TestRun $run) => $run->status->value);
        $latest = $runs()->latest('id')->first();

        return [
            'running' => (int) $counts->get('running', 0),
            'queued' => (int) $counts->get('queued', 0),
            'waiting' => (int) $counts->get('awaiting_deploy', 0),
            'failed' => $runs()->where('status', RunStatus::Failed)->where('finished_at', '>=', now()->subDay())->count(),
            'runner' => RunnerEndpoint::for($user) !== null,
            'model' => $user->aiConnections()->exists(),
            'github' => $user->githubAccounts()->exists(),
            'latest' => $latest ? [
                'id' => $latest->public_id,
                'status' => $latest->status->value,
                'statusLabel' => $latest->status->label(),
                'pullRequestNumber' => $latest->pull_request_number,
                'title' => $latest->pull_request_title,
            ] : null,
        ];
    }
}

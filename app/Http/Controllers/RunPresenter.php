<?php

namespace App\Http\Controllers;

use App\Models\TestRun;

class RunPresenter
{
    /** @return array<string, mixed> */
    public static function summary(TestRun $run): array
    {
        return [
            'id' => $run->public_id,
            'status' => $run->status->value,
            'statusLabel' => $run->status->label(),
            'pullRequestNumber' => $run->pull_request_number,
            'title' => $run->pull_request_title,
            'commit' => $run->commit_sha ? substr($run->commit_sha, 0, 7) : null,
            'project' => ['id' => $run->project->public_id, 'name' => $run->project->name],
            'createdAt' => $run->created_at->toIso8601String(),
        ];
    }
}

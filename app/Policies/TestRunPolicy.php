<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\TestRun;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TestRunPolicy
{
    public function view(User|Project $actor, TestRun $run): bool|Response
    {
        if ($actor instanceof Project) {
            return $run->project_id === $actor->id ?: Response::denyAsNotFound();
        }

        return $this->manage($actor, $run);
    }

    public function manage(User $user, TestRun $run): bool
    {
        return $run->project->user_id === $user->id;
    }
}

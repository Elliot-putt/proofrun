<?php

namespace App\Policies;

use App\Models\TestRun;
use App\Models\User;

class TestRunPolicy
{
    public function manage(User $user, TestRun $run): bool
    {
        return $run->project->user_id === $user->id;
    }
}

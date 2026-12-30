<?php

namespace App\Actions\Account;

use App\Actions\Projects\DeleteProject;
use App\Models\Project;
use App\Models\User;

readonly class DeleteAccount
{
    public function __construct(private DeleteProject $deleteProject)
    {
    }

    public function handle(User $user): void
    {
        $user->projects()->get()->each(fn (Project $project) => $this->deleteProject->handle($project));

        $user->tokens()->delete();
        $user->delete();
    }
}

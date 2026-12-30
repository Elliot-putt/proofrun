<?php

namespace App\Actions\Dashboard;

use App\Data\Dashboard\SetupData;
use App\Integrations\Runner\RunnerEndpointResolver;
use App\Models\User;

readonly class CheckSetup
{
    public function __construct(private RunnerEndpointResolver $endpoints)
    {
    }

    public function handle(User $user): SetupData
    {
        return new SetupData(
            github: $user->githubAccounts()->exists(),
            ai: $user->aiConnections()->exists(),
            runner: $this->endpoints->for($user) !== null,
            project: $user->projects()->exists(),
        );
    }
}

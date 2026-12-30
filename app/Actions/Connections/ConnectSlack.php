<?php

namespace App\Actions\Connections;

use App\Contracts\SlackApi;
use App\Models\User;

readonly class ConnectSlack
{
    public function __construct(private SlackApi $slack)
    {
    }

    public function handle(User $user, string $token): void
    {
        $workspace = $this->slack->workspace($token);

        $user->slackConnection()->updateOrCreate([], ['bot_token' => $token, 'workspace' => $workspace]);
    }
}

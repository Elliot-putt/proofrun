<?php

namespace App\Actions\Connections;

use App\Data\Connections\AiConnectionData;
use App\Models\AiConnection;
use App\Models\User;
use Illuminate\Support\Collection;

readonly class ListAiConnections
{
    /** @return Collection<int, AiConnectionData> */
    public function handle(User $user): Collection
    {
        return $user->aiConnections()->latest('id')->get()
            ->map(fn (AiConnection $connection) => AiConnectionData::fromModel($connection));
    }
}

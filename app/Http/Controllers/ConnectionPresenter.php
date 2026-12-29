<?php

namespace App\Http\Controllers;

use App\Models\AiConnection;
use App\Models\User;

class ConnectionPresenter
{
    /** @return list<array{id: int, provider: string, label: string, model: string}> */
    public static function aiConnections(User $user): array
    {
        return $user->aiConnections()->latest('id')->get()->map(fn (AiConnection $connection) => [
            'id' => $connection->id,
            'provider' => $connection->provider->value,
            'label' => $connection->provider->label(),
            'model' => $connection->model,
        ])->all();
    }
}

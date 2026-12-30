<?php

namespace App\Policies;

use App\Models\AiConnection;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AiConnectionPolicy
{
    public function delete(User $user, AiConnection $connection): Response
    {
        return $connection->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}

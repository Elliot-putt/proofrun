<?php

namespace App\Actions\Account;

use App\Models\User;

readonly class UpdateProfile
{
    /** @param array{name: string, email: string} $attributes */
    public function handle(User $user, array $attributes): User
    {
        $user->fill($attributes);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return $user;
    }
}

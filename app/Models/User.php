<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens;
    use HasFactory;
    use Notifiable;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function hasVerifiedEmail(): bool
    {
        return ! config('proofrun.verify_email') || $this->email_verified_at !== null;
    }

    public function githubAccounts(): HasMany
    {
        return $this->hasMany(GitHubAccount::class);
    }

    public function cloudConnection(): HasOne
    {
        return $this->hasOne(CloudConnection::class);
    }

    public function slackConnection(): HasOne
    {
        return $this->hasOne(SlackConnection::class);
    }

    public function aiConnections(): HasMany
    {
        return $this->hasMany(AiConnection::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function hasPassword(): bool
    {
        return $this->password !== null;
    }

    public function canDisconnectGitHub(): bool
    {
        return $this->hasPassword() || $this->githubAccounts()->count() > 1;
    }

    public function isAdministrator(): bool
    {
        $admin = config('proofrun.admin_email');

        return filled($admin) && Str::lower($this->email) === Str::lower($admin) && $this->hasVerifiedEmail();
    }
}

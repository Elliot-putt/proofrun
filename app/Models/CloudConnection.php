<?php

namespace App\Models;

use App\Enums\CloudAuthType;
use App\Enums\RunnerStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'auth_type',
    'access_token',
    'refresh_token',
    'expires_at',
    'account_id',
    'account_name',
    'runner_url',
    'runner_secret',
    'runner_status',
    'runner_error',
    'deployed_at',
])]
#[Hidden(['access_token', 'refresh_token', 'runner_secret'])]
class CloudConnection extends Model
{
    private const DEPLOY_STALE_AFTER_MINUTES = 20;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'auth_type' => CloudAuthType::class,
            'runner_status' => RunnerStatus::class,
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'runner_secret' => 'encrypted',
            'expires_at' => 'datetime',
            'deployed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isDeploying(): bool
    {
        return $this->runner_status === RunnerStatus::Deploying
            && $this->updated_at->isAfter(now()->subMinutes(self::DEPLOY_STALE_AFTER_MINUTES));
    }

    public function markDeploymentFailed(?string $reason): void
    {
        $this->update(['runner_status' => RunnerStatus::Failed, 'runner_error' => $reason]);
    }

    public function usesOAuth(): bool
    {
        return $this->auth_type === CloudAuthType::OAuth;
    }
}

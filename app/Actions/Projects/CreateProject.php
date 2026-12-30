<?php

namespace App\Actions\Projects;

use App\Contracts\GitHubApi;
use App\Data\Integrations\RepositoryData;
use App\Models\Project;
use App\Models\User;
use Illuminate\Validation\ValidationException;

readonly class CreateProject
{
    public function __construct(private GitHubApi $github)
    {
    }

    /** @param array<string, mixed> $attributes */
    public function handle(User $user, array $attributes, string $deployToken): Project
    {
        $repository = $this->repository($user, $attributes['repository'], fresh: false)
            ?? $this->repository($user, $attributes['repository'], fresh: true)
            ?? throw ValidationException::withMessages(['repository' => 'That repository is not available to your GitHub account.']);

        return $user->projects()->create([
            ...$attributes,
            'installation_id' => $repository->installationId,
            'deploy_token_hash' => Project::hashToken($deployToken),
        ]);
    }

    private function repository(User $user, string $name, bool $fresh): ?RepositoryData
    {
        return $this->github->repositoriesFor($user, $fresh)->firstWhere('fullName', $name);
    }
}

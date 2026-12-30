<?php

namespace Database\Factories;

use App\Enums\TokenAbility;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'Shop',
            'repository' => 'acme/shop',
            'installation_id' => 99,
            'deploy_branch' => 'main',
            'app_url' => 'https://staging.example.com/login',
            'instructions' => 'Sign in as Admin & open <Orders>.',
        ];
    }

    public function withDeployToken(string $token): static
    {
        return $this->afterCreating(fn (Project $project) => $project->tokens()->create([
            'name' => 'deploy',
            'token' => hash('sha256', $token),
            'abilities' => [TokenAbility::Deploy->value],
        ]));
    }
}

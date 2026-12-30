<?php

namespace Database\Factories;

use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Models\Project;
use App\Models\TestRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TestRun>
 */
class TestRunFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'status' => RunStatus::Queued,
            'trigger' => RunTrigger::Manual,
        ];
    }

    public function status(RunStatus $status): static
    {
        return $this->state(['status' => $status]);
    }

    public function forPullRequest(int $number): static
    {
        return $this->state(['pull_request_number' => $number]);
    }

    public function awaitingDeploy(): static
    {
        return $this->state(['status' => RunStatus::AwaitingDeploy, 'trigger' => RunTrigger::Merge]);
    }

    public function running(): static
    {
        return $this->state(['status' => RunStatus::Running, 'started_at' => now()]);
    }

    public function finished(RunStatus $status): static
    {
        return $this->state(['status' => $status, 'started_at' => now()->subMinutes(3), 'finished_at' => now()->subMinute()]);
    }
}

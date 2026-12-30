<?php

namespace Tests\Feature\Proofrun;

use App\Enums\RunStatus;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

class DashboardTest extends ProofrunTestCase
{
    public function test_the_dashboard_counts_only_the_users_own_runs(): void
    {
        $user = User::factory()->create();
        $project = $this->project($user);
        $other = $this->project(User::factory()->create());

        foreach ([[$project, 1, RunStatus::Passed], [$project, 2, RunStatus::Failed], [$other, 3, RunStatus::Failed]] as [$owner, $number, $status]) {
            $owner->runs()->create([
                'status' => $status,
                'trigger' => 'manual',
                'pull_request_number' => $number,
                'started_at' => now()->subMinutes(3),
                'finished_at' => now()->subMinute(),
            ]);
        }
        $project->runs()->create(['status' => RunStatus::AwaitingDeploy, 'trigger' => 'webhook', 'pull_request_number' => 4]);

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dashboard.today.deployed', 2)
            ->where('dashboard.today.passed', 1)
            ->where('dashboard.today.failed', 1)
            ->has('dashboard.attention', 1)
            ->has('dashboard.failing', 1)
            ->has('dashboard.hours', 24)
            ->where('dashboard.metrics.median', 120)
            ->where('dashboard.metrics.passRate', 50));
    }
}

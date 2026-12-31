<?php

namespace Tests\Feature\Proofrun;

use App\Actions\Projects\CheckReadiness;
use App\Data\Projects\ReadinessCheckData;

class ReadinessTest extends ProofrunTestCase
{
    public function test_it_lists_what_a_project_is_still_missing(): void
    {
        $project = $this->project();

        $this->assertSame(['deploy'], $this->missing($project->user, $project->public_id));

        $project->update(['instructions' => null]);
        $project->credentials()->delete();
        $project->user->aiConnections()->delete();
        config(['proofrun.runner.driver' => 'cloudflare']);

        $this->assertSame(['runner', 'model', 'account', 'instructions', 'deploy'], $this->missing($project->user, $project->public_id));
    }

    public function test_a_used_deploy_token_completes_the_list(): void
    {
        $project = $this->project();
        $project->tokens()->update(['last_used_at' => now()]);

        $this->assertSame([], $this->missing($project->user, $project->public_id));
    }

    public function test_the_project_pages_receive_the_checks(): void
    {
        $project = $this->project();

        $this->actingAs($project->user)->get(route('projects.index'))
            ->assertInertia(fn ($page) => $page->has("readiness.{$project->public_id}", 5));
        $this->actingAs($project->user)->get(route('projects.show', $project))
            ->assertInertia(fn ($page) => $page->has('readiness', 5));
    }

    /** @return list<string> */
    private function missing(\App\Models\User $user, string $project): array
    {
        return collect(app(CheckReadiness::class)->handle($user->fresh())->get($project))
            ->reject(fn (ReadinessCheckData $check) => $check->done)
            ->pluck('key')
            ->values()
            ->all();
    }
}

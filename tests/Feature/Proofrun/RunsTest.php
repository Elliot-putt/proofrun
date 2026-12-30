<?php

namespace Tests\Feature\Proofrun;

use App\Enums\RunStatus;
use App\Models\Project;
use App\Models\TestRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

class RunsTest extends ProofrunTestCase
{
    public function test_the_runs_table_filters_the_users_own_runs(): void
    {
        $user = User::factory()->create();
        $project = $this->project($user);
        $other = $this->project(User::factory()->create());

        collect([[$project, RunStatus::Passed], [$project, RunStatus::Errored], [$other, RunStatus::Errored]])
            ->eachSpread(fn (Project $owner, RunStatus $status) => TestRun::factory()->for($owner)->finished($status)->create());

        $this->actingAs($user)->get('/runs?status=untested&since=24h&on=finished')->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->has('runs.data', 1)->where('runs.data.0.status', 'errored')
        );
    }

    public function test_a_conversation_is_encrypted_and_private(): void
    {
        $user = User::factory()->create();
        $run = $this->testRun($this->project($user), RunStatus::Failed);
        $run->events()->create(['seq' => 1, 'kind' => 'assistant', 'payload' => ['text' => 'The button is missing'], 'created_at' => now()]);

        $this->assertStringNotContainsString('button', DB::table('run_events')->value('payload'));

        $this->actingAs($user)->get("/runs/{$run->public_id}")->assertInertia(
            fn (AssertableInertia $page) => $page->where('transcript.0.text', 'The button is missing')
        );
        $this->actingAs($user)->get("/runs/{$run->public_id}/transcript")->assertOk()->assertDownload();
        $this->actingAs(User::factory()->create())->get("/runs/{$run->public_id}/transcript")->assertForbidden();
    }
}

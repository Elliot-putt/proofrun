<?php

namespace Tests\Feature\Proofrun;

use App\Actions\Costs\OpenCharge;
use App\Actions\Costs\RecordUsage;
use App\Actions\Costs\SummariseSpend;
use App\Actions\Fixes\CollectFix;
use App\Actions\Runs\CollectRunResult;
use App\Ai\Agents\InstructionWriter;
use App\Data\Integrations\TokenUsageData;
use App\Enums\FixStatus;
use App\Enums\RunStatus;
use App\Models\AiCharge;
use App\Services\Ai\ModelPricing;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

class CostTest extends ProofrunTestCase
{
    private const STEP = ['input' => 1_000_000, 'output' => 100_000, 'reasoning' => 100_000, 'cacheRead' => 1_000_000, 'cacheWrite' => 1_000_000, 'cost' => 0];

    public function test_tokens_are_priced_from_the_table_then_the_runner_and_are_otherwise_unknown(): void
    {
        $pricing = app(ModelPricing::class);
        $steps = TokenUsageData::listFromRunner([self::STEP]);

        $this->assertEqualsWithDelta(6.6, $pricing->usd('anthropic/claude-sonnet-5-6', $steps), 0.000001);
        $this->assertNull($pricing->usd('anthropic/claude-test', $steps));
        $this->assertSame(0.5, $pricing->usd('anthropic/claude-test', TokenUsageData::listFromRunner([[...self::STEP, 'cost' => 0.5]])));
        $this->assertNull($pricing->usd('anthropic/claude-sonnet-5-6', []));
    }

    public function test_long_prompts_use_the_higher_rate_one_request_at_a_time(): void
    {
        $steps = TokenUsageData::listFromRunner([['input' => 100_000], ['input' => 100_001]]);

        $this->assertEqualsWithDelta(0.01 + 0.0500005, app(ModelPricing::class)->usd('anthropic/claude-haiku-5-5-20261001', $steps), 0.000001);
    }

    public function test_a_timed_out_run_keeps_what_it_spent_and_the_rate_it_started_with(): void
    {
        Queue::fake();
        config(['proofrun.costs.usd_to_gbp' => 0.5]);
        $project = $this->project();
        $run = $this->testRun($project, RunStatus::Running);
        $run->update(['started_at' => now()->subDay()]);
        app(OpenCharge::class)->handle($project, 'anthropic/claude-sonnet-5-6', $run);
        config(['proofrun.costs.usd_to_gbp' => 0.9]);
        Http::fake([
            '*/transcript*' => Http::response(['events' => []]),
            'runner.test/*' => Http::response(['status' => 'running', 'usage' => [self::STEP]]),
        ]);

        app(CollectRunResult::class)->handle($run);

        $this->assertSame(RunStatus::Errored, $run->refresh()->status);
        $this->assertEqualsWithDelta(3.3, $run->charge->pounds(), 0.000001);
        $this->actingAs($project->user)->get("/runs/{$run->public_id}")->assertInertia(fn ($page) => $page->where('run.cost.pounds', 3.3)->where('run.fixCost.sessions', 0)->where('run.triggerLabel', $run->trigger->label())->where('run.startedAt', $run->started_at?->toIso8601String()));
    }

    public function test_an_errored_fix_keeps_what_it_spent(): void
    {
        $project = $this->project();
        $run = $this->testRun($project, RunStatus::Failed);
        $attempt = $run->fix()->create(['status' => FixStatus::Running]);
        app(OpenCharge::class)->handle($project, 'anthropic/claude-sonnet-5-6', $run, $attempt);
        Http::fake(['runner.test/*' => Http::response(['status' => 'errored', 'error' => 'Boom', 'usage' => [self::STEP]])]);

        app(CollectFix::class)->handle($attempt);

        $this->assertSame(FixStatus::Failed, $attempt->refresh()->status);
        $this->assertEqualsWithDelta(6.6, $attempt->charge->cost_usd, 0.000001);
        $this->assertNull($run->charge);
        $this->actingAs($project->user)->get('/fixes')->assertInertia(fn ($page) => $page->where('fixes.0.cost.unknown', 0));
    }

    public function test_totals_count_unknown_sessions_apart_and_only_for_the_owner(): void
    {
        config(['proofrun.costs.usd_to_gbp' => 0.5]);
        $project = $this->project();
        $steps = TokenUsageData::listFromRunner([self::STEP]);
        app(RecordUsage::class)->handle(app(OpenCharge::class)->handle($project, 'anthropic/claude-sonnet-5-6'), $steps);
        app(RecordUsage::class)->handle(app(OpenCharge::class)->handle($project, 'anthropic/claude-test'), $steps);
        app(OpenCharge::class)->handle($this->project(), 'anthropic/claude-sonnet-5-6');

        $spend = app(SummariseSpend::class)->forUser($project->user);

        $this->assertEqualsWithDelta(3.3, $spend->allTime->pounds, 0.000001);
        $this->assertSame([2, 1], [$spend->week->sessions, $spend->week->unknown]);
        $this->actingAs($project->user)->get('/dashboard')->assertInertia(fn ($page) => $page->where('dashboard.spend.allTime.unknown', 1));
        $this->actingAs($project->user)->get('/projects')->assertInertia(fn ($page) => $page->where("costs.{$project->public_id}.sessions", 2));
        $this->actingAs($project->user)->get("/projects/{$project->public_id}")->assertInertia(fn ($page) => $page->where('spend.allTime.sessions', 2));
    }

    public function test_drafting_instructions_is_charged_to_the_project(): void
    {
        $this->githubApp();
        $project = $this->project();
        Http::fake(['*/git/trees/main*' => Http::response(['tree' => []])]);
        InstructionWriter::fake(['Sign in at /login.']);

        $this->actingAs($project->user)->post("/projects/{$project->public_id}/instructions");

        $charge = AiCharge::sole();
        $this->assertSame([$project->id, null, 'anthropic/claude-test'], [$charge->project_id, $charge->test_run_id, $charge->model]);
    }
}

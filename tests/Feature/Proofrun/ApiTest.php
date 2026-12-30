<?php

namespace Tests\Feature\Proofrun;

use App\Enums\RunStatus;
use App\Enums\TokenAbility;
use App\Models\User;

class ApiTest extends ProofrunTestCase
{
    public function test_a_user_token_reads_only_its_owners_data(): void
    {
        $user = User::factory()->create();
        $mine = $this->testRun($this->project($user));
        $theirs = $this->testRun($this->project());
        $token = $user->createToken('ci', [TokenAbility::ReadRuns->value, TokenAbility::ReadProjects->value])->plainTextToken;

        $this->withToken($token)->getJson('/api/projects')->assertOk()->assertJsonCount(1, 'data');
        $this->withToken($token)->getJson('/api/runs')->assertOk()->assertJsonCount(1, 'data');
        $this->withToken($token)->getJson("/api/runs/{$mine->public_id}")->assertOk();
        $this->withToken($token)->getJson("/api/runs/{$mine->public_id}/transcript")->assertOk();
        $this->withToken($token)->getJson("/api/runs/{$theirs->public_id}")->assertForbidden();
        $this->withToken($token)->getJson("/api/runs/{$theirs->public_id}/transcript")->assertForbidden();
    }

    public function test_abilities_limit_what_a_token_can_do(): void
    {
        $user = User::factory()->create();
        $project = $this->project($user);
        $run = $this->testRun($project, RunStatus::AwaitingDeploy);
        $token = $user->createToken('read', [TokenAbility::ReadRuns->value])->plainTextToken;

        $this->withToken($token)->getJson('/api/projects')->assertForbidden();
        $this->withToken($token)->postJson("/api/projects/{$project->public_id}/runs")->assertForbidden();
        $this->withToken($token)->postJson("/api/runs/{$run->public_id}/release")->assertForbidden();
        $this->withToken($token)->postJson('/api/deployments')->assertForbidden();
    }

    public function test_a_deploy_token_cannot_use_the_user_api(): void
    {
        $this->project();

        $this->withToken(self::TOKEN)->getJson('/api/runs')->assertForbidden();
        $this->withToken(self::TOKEN)->getJson('/api/projects')->assertForbidden();
    }

    public function test_tokens_are_created_and_revoked_from_the_profile(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create()->createToken('theirs', [TokenAbility::ReadRuns->value])->accessToken;

        $this->actingAs($user)->post('/settings/tokens', ['name' => 'ci', 'abilities' => ['deploy']])->assertSessionHasErrors('abilities.0');
        $this->actingAs($user)->post('/settings/tokens', ['name' => 'ci', 'abilities' => ['runs:read']])->assertSessionHas('apiToken');
        $this->actingAs($user)->delete("/settings/tokens/{$other->id}")->assertNotFound();
        $this->actingAs($user)->delete("/settings/tokens/{$user->tokens()->sole()->id}")->assertRedirect();

        $this->assertSame(0, $user->tokens()->count());
    }
}

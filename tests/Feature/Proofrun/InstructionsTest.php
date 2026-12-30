<?php

namespace Tests\Feature\Proofrun;

use App\Ai\Agents\InstructionWriter;
use App\Enums\DraftStatus;
use Illuminate\Support\Facades\Http;

class InstructionsTest extends ProofrunTestCase
{
    public function test_it_drafts_instructions_from_the_repository_without_sending_secrets(): void
    {
        $this->githubApp();
        $project = $this->project();
        Http::fake([
            '*/git/trees/main*' => Http::response(['tree' => [
                ['type' => 'blob', 'path' => 'README.md'],
                ['type' => 'blob', 'path' => '.env.production'],
            ]]),
            '*/contents/README.md*' => Http::response(['content' => base64_encode('A shop with a basket.')]),
        ]);
        InstructionWriter::fake(['Sign in at /login.']);

        $this->actingAs($project->user)->post("/projects/{$project->public_id}/instructions")->assertRedirect();

        $project->refresh();
        $this->assertSame(DraftStatus::Ready, $project->instructions_status);
        $this->assertSame('Sign in at /login.', $project->instructions_draft);
        $this->assertSame('Sign in as Admin & open <Orders>.', $project->instructions);
        InstructionWriter::assertPrompted(fn ($prompt) => str_contains($prompt->prompt, 'A shop with a basket.')
            && ! str_contains($prompt->prompt, '.env') && ! str_contains($prompt->prompt, 'hunter2'));
    }

    public function test_a_draft_goes_once_new_instructions_are_saved(): void
    {
        $project = $this->project();
        $project->update(['instructions_status' => DraftStatus::Ready, 'instructions_draft' => 'Sign in at /login.']);
        $settings = ['name' => 'Shop', 'deploy_branch' => 'main', 'app_url' => 'https://staging.example.com/login', 'instructions' => $project->instructions];

        $this->actingAs($project->user)->put("/projects/{$project->public_id}", $settings)->assertRedirect();
        $this->assertSame(DraftStatus::Ready, $project->refresh()->instructions_status);

        $this->actingAs($project->user)->put("/projects/{$project->public_id}", [...$settings, 'instructions' => 'Sign in at /login.'])->assertRedirect();
        $this->assertNull($project->refresh()->instructions_draft);
    }

    public function test_it_asks_for_a_model_first(): void
    {
        $project = $this->project();
        $project->user->aiConnections()->delete();

        $this->actingAs($project->user)->post("/projects/{$project->public_id}/instructions")->assertSessionHasErrors('instructions');
    }
}

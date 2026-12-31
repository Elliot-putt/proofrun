<?php

namespace Tests\Feature\Proofrun;

use App\Models\User;

class CredentialTest extends ProofrunTestCase
{
    public function test_an_account_can_be_edited_and_keeps_its_password_when_left_empty(): void
    {
        $project = $this->project();
        $credential = $project->credentials()->first();
        $url = route('projects.credentials.update', [$project, $credential]);

        $this->actingAs($project->user)->put($url, ['name' => 'Admin', 'username' => 'new@example.com', 'password' => ''])
            ->assertSessionHasNoErrors();
        $this->assertSame('new@example.com', $credential->fresh()->username);
        $this->assertSame('hunter2-secret', $credential->fresh()->password);

        $this->put($url, ['name' => 'Owner', 'username' => 'new@example.com', 'password' => 'changed'])->assertSessionHasNoErrors();
        $this->assertSame('changed', $credential->fresh()->password);
    }

    public function test_only_the_owner_can_edit_an_account_on_their_own_project(): void
    {
        $project = $this->project();
        $other = $this->project(User::factory()->create());
        $payload = ['name' => 'Admin', 'username' => 'taken@example.com'];

        $this->actingAs($other->user)->put(route('projects.credentials.update', [$project, $project->credentials()->first()]), $payload)
            ->assertForbidden();
        $this->put(route('projects.credentials.update', [$other, $project->credentials()->first()]), $payload)->assertNotFound();
        $this->assertSame('admin@example.com', $project->credentials()->first()->username);
    }
}

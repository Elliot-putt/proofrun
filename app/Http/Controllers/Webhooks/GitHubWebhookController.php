<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\GitHub\GitHubAppCredentials;
use App\Services\Testing\RunCreator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class GitHubWebhookController extends Controller
{
    public function __invoke(Request $request, GitHubAppCredentials $credentials, RunCreator $creator): Response
    {
        $secret = $credentials->current()?->webhook_secret;
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), (string) $secret);

        abort_unless($secret && hash_equals($expected, (string) $request->header('X-Hub-Signature-256')), 401);

        match ($request->header('X-GitHub-Event')) {
            'pull_request' => $this->pullRequest($request, $creator),
            'deployment_status' => $this->deploymentStatus($request, $creator),
            default => null,
        };

        return response()->noContent();
    }

    private function pullRequest(Request $request, RunCreator $creator): void
    {
        if ($request->input('action') !== 'closed' || $request->boolean('pull_request.merged') !== true) {
            return;
        }

        $this->projects($request)
            ->where('deploy_branch', $request->input('pull_request.base.ref'))
            ->each(fn (Project $project) => $creator->awaitDeploy(
                $project,
                (int) $request->input('pull_request.number'),
                (string) $request->input('pull_request.title'),
                $request->input('pull_request.merge_commit_sha'),
            ));
    }

    private function deploymentStatus(Request $request, RunCreator $creator): void
    {
        if ($request->input('deployment_status.state') !== 'success') {
            return;
        }

        $sha = (string) $request->input('deployment.sha');

        $this->projects($request)->each(function (Project $project) use ($creator, $sha) {
            if ($project->runs()->where('commit_sha', $sha)->where('status', 'awaiting_deploy')->exists()) {
                $creator->deployed($project, null, $sha, 'github_deployment');
            }
        });
    }

    /** @return Collection<int, Project> */
    private function projects(Request $request): Collection
    {
        return Project::query()
            ->where('enabled', true)
            ->where('repository', (string) $request->input('repository.full_name'))
            ->where('installation_id', (int) $request->input('installation.id'))
            ->get();
    }
}

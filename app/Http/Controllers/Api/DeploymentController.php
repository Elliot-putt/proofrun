<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\TestRun;
use App\Services\Testing\RunCreator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeploymentController extends Controller
{
    public function store(Request $request, RunCreator $creator): JsonResponse
    {
        $project = $this->project($request);

        $data = $request->validate([
            'pull_request' => ['nullable', 'integer', 'min:1'],
            'commit' => ['nullable', 'string', 'regex:/^[0-9a-f]{7,40}$/i'],
        ]);

        $runs = $creator->deployed(
            $project,
            isset($data['pull_request']) ? (int) $data['pull_request'] : null,
            $data['commit'] ?? null,
        );

        return response()->json(['runs' => $runs->map(fn (TestRun $run) => $this->present($run))->values()], 202);
    }

    public function show(Request $request, TestRun $run): JsonResponse
    {
        abort_unless($run->project_id === $this->project($request)->id, 404);

        return response()->json($this->present($run));
    }

    private function project(Request $request): Project
    {
        $token = (string) $request->bearerToken();
        $project = $token === '' ? null : Project::query()->where('deploy_token_hash', Project::hashToken($token))->first();

        abort_if($project === null, 401, 'Unknown deploy token.');
        abort_unless($project->enabled, 409, 'This project is paused.');

        return $project;
    }

    /** @return array<string, mixed> */
    private function present(TestRun $run): array
    {
        return [
            'id' => $run->public_id,
            'status' => $run->status->value,
            'finished' => $run->status->isFinished(),
            'summary' => $run->summary,
            'pull_request' => $run->pull_request_number,
            'url' => route('runs.show', $run),
            'status_url' => route('api.runs.show', $run),
        ];
    }
}

<?php

namespace App\Http\Controllers\Projects;

use App\Actions\Connections\ListAiConnections;
use App\Actions\Costs\SummariseSpend;
use App\Actions\Fixes\ListFixes;
use App\Actions\Projects\CheckReadiness;
use App\Actions\Projects\CreateProject;
use App\Actions\Projects\DeleteProject;
use App\Actions\Projects\ListRepositories;
use App\Actions\Projects\RotateDeployToken;
use App\Contracts\SlackApi;
use App\Data\Projects\CredentialData;
use App\Data\Projects\ProjectData;
use App\Data\Projects\ProjectListItemData;
use App\Data\Runs\RunSummaryData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Integrations\GitHub\GitHubAppCredentials;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    private const RECENT_RUNS = 30;

    public function index(Request $request, SummariseSpend $spend, CheckReadiness $readiness): Response
    {
        return Inertia::render('Projects/Index', [
            'projects' => ProjectListItemData::collect($request->user()->projects()->withCount('runs')->latest('id')->get()),
            'costs' => $spend->byProject($request->user()),
            'readiness' => $readiness->handle($request->user()),
        ]);
    }

    public function create(Request $request, ListRepositories $repositories, ListAiConnections $aiConnections, GitHubAppCredentials $credentials): Response
    {
        $user = $request->user();
        $fresh = $request->boolean('refresh') || $request->has('setup_action');

        return Inertia::render('Projects/Create', [
            'repositories' => Inertia::defer(fn () => $repositories->handle($user, $fresh)),
            'githubConnected' => $user->githubAccounts()->exists(),
            'installUrl' => $credentials->installationUrl(),
            'aiConnections' => $aiConnections->handle($user),
        ]);
    }

    public function store(StoreProjectRequest $request, CreateProject $create, RotateDeployToken $rotate): RedirectResponse
    {
        $project = $create->handle($request->user(), $request->validated());

        return to_route('projects.show', $project)->with('deployToken', $rotate->handle($project));
    }

    public function show(Request $request, Project $project, ListAiConnections $aiConnections, SlackApi $slack, ListFixes $fixes, SummariseSpend $spend, CheckReadiness $readiness): Response
    {
        $token = $request->user()->slackConnection?->bot_token;

        return Inertia::render('Projects/Show', [
            'project' => ProjectData::fromModel($project),
            'credentials' => CredentialData::collect($project->credentials),
            'runs' => RunSummaryData::collect($project->runs()->with(['project:id,name,public_id', 'charge'])->latest('id')->limit(self::RECENT_RUNS)->get()),
            'aiConnections' => $aiConnections->handle($request->user()),
            'deployToken' => $request->session()->get('deployToken'),
            'fixes' => $fixes->handle($request->user(), $project),
            'spend' => $spend->forProject($project),
            'readiness' => $readiness->handle($request->user())->get($project->public_id),
            'slackConnected' => $token !== null,
            'slackChannels' => Inertia::defer(fn () => $token ? rescue(fn () => $slack->channels($token), []) : []),
            'deployUrl' => route('api.deployments.store'),
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $project->fill($request->validated());

        if ($project->isDirty('instructions')) {
            $project->discardInstructionDraft();
        }

        $project->save();

        return back()->with('status', 'Project saved.');
    }

    public function destroy(Project $project, DeleteProject $delete): RedirectResponse
    {
        $delete->handle($project);

        return to_route('projects.index');
    }
}

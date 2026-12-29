<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectRequest;
use App\Models\Project;
use App\Models\TestRun;
use App\Models\User;
use App\Services\GitHub\GitHubClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ProjectController extends Controller
{
    public function __construct(private readonly GitHubClient $github)
    {
    }

    public function index(Request $request): Response
    {
        return Inertia::render('Projects/Index', [
            'projects' => $request->user()->projects()->withCount('runs')->latest('id')->get()->map(fn (Project $project) => [
                'id' => $project->public_id,
                'name' => $project->name,
                'repository' => $project->repository,
                'branch' => $project->deploy_branch,
                'enabled' => $project->enabled,
                'runs' => $project->runs_count,
            ]),
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        $connected = $user->githubAccounts()->exists();
        $fresh = $request->boolean('refresh') || $request->has('setup_action');

        return Inertia::render('Projects/Create', [
            'repositories' => Inertia::defer(fn () => $connected ? $this->repositories($user, $fresh) : ['items' => [], 'error' => null]),
            'githubConnected' => $connected,
            'installUrl' => $this->github->installationUrl(),
            'aiConnections' => ConnectionPresenter::aiConnections($user),
        ]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        $named = fn (bool $fresh) => collect($this->github->repositoriesFor($request->user(), $fresh))
            ->firstWhere('full_name', $request->validated('repository'));

        $repository = $named(false) ?? $named(true);

        if ($repository === null) {
            throw ValidationException::withMessages(['repository' => 'That repository is not available to your GitHub account.']);
        }

        $token = Project::newDeployToken();

        $project = $request->user()->projects()->create([
            ...$request->validated(),
            'installation_id' => $repository['installation_id'],
            'deploy_token_hash' => Project::hashToken($token),
        ]);

        return redirect()->route('projects.show', $project)->with('deployToken', $token);
    }

    public function show(Request $request, Project $project): Response
    {
        Gate::authorize('manage', $project);

        return Inertia::render('Projects/Show', [
            'project' => [
                'id' => $project->public_id,
                'name' => $project->name,
                'repository' => $project->repository,
                'deploy_branch' => $project->deploy_branch,
                'app_url' => $project->app_url,
                'instructions' => $project->instructions,
                'allowed_hosts' => $project->allowed_hosts,
                'ai_connection_id' => $project->ai_connection_id,
                'enabled' => $project->enabled,
                'comment_on_pull_request' => $project->comment_on_pull_request,
            ],
            'credentials' => $project->credentials->map(fn ($credential) => [
                'id' => $credential->id,
                'name' => $credential->name,
                'username' => $credential->username,
                'notes' => $credential->notes,
            ]),
            'runs' => $project->runs()->with('project')->latest('id')->limit(30)->get()->map(fn (TestRun $run) => RunPresenter::summary($run)),
            'aiConnections' => ConnectionPresenter::aiConnections($request->user()),
            'deployToken' => $request->session()->get('deployToken'),
            'deployUrl' => route('api.deployments.store'),
        ]);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('manage', $project);

        $project->update($request->safe()->except('repository'));

        return back()->with('status', 'Project saved.');
    }

    public function rotateToken(Project $project): RedirectResponse
    {
        Gate::authorize('manage', $project);

        $token = Project::newDeployToken();
        $project->update(['deploy_token_hash' => Project::hashToken($token)]);

        return back()->with('deployToken', $token);
    }

    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('manage', $project);

        $project->delete();

        return redirect()->route('projects.index');
    }

    /** @return array{items: list<array<string, mixed>>, error: string|null} */
    private function repositories(User $user, bool $fresh): array
    {
        try {
            return ['items' => $this->github->repositoriesFor($user, $fresh), 'error' => null];
        } catch (Throwable $exception) {
            report($exception);

            return ['items' => [], 'error' => 'Your repositories could not be loaded from GitHub. Connect GitHub again.'];
        }
    }
}

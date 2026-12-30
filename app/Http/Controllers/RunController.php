<?php

namespace App\Http\Controllers;

use App\Enums\RunStatus;
use App\Jobs\StartTestRun;
use App\Models\Project;
use App\Models\RunEvent;
use App\Models\TestRun;
use App\Services\Testing\RunCreator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RunController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', 'max:200'],
            'on' => ['nullable', 'in:created,started,finished'],
            'since' => ['nullable', 'in:24h,7d,30d'],
            'hour' => ['nullable', 'date'],
            'project' => ['nullable', 'string', 'max:40'],
            'q' => ['nullable', 'string', 'max:120'],
            'pr' => ['nullable', 'boolean'],
        ]);
        $projects = $request->user()->projects();
        $statuses = collect(explode(',', $filters['status'] ?? ''))
            ->flatMap(fn (string $status) => $status === 'untested' ? ['errored', 'could_not_test'] : [$status])
            ->filter();
        $column = ($filters['on'] ?? 'created').'_at';

        $runs = TestRun::query()
            ->whereIn('project_id', (clone $projects)->select('id'))
            ->with('project:id,name,public_id')
            ->when($statuses->isNotEmpty(), fn (Builder $query) => $query->whereIn('status', $statuses))
            ->when($filters['since'] ?? null, fn (Builder $query, string $since) => $query->where($column, '>=', match ($since) {
                '24h' => now()->subDay(),
                '7d' => now()->subWeek(),
                default => now()->subDays(30),
            }))
            ->when($filters['hour'] ?? null, function (Builder $query, string $hour) {
                $start = Carbon::parse($hour)->setTimezone(config('app.timezone'))->startOfHour();
                $query->whereBetween('finished_at', [$start, $start->copy()->endOfHour()]);
            })
            ->when($filters['project'] ?? null, fn (Builder $query, string $id) => $query->whereRelation('project', 'public_id', $id))
            ->when($filters['pr'] ?? null, fn (Builder $query) => $query->whereNotNull('pull_request_number'))
            ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $query->where(fn (Builder $any) => $any
                ->whereLike('pull_request_title', "%{$term}%")
                ->orWhereLike('summary', "%{$term}%")
                ->orWhereLike('error', "%{$term}%")
                ->orWhere('pull_request_number', (int) ltrim($term, '#'))))
            ->latest('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (TestRun $run) => [
                ...RunPresenter::summary($run),
                'trigger' => $run->trigger,
                'reason' => $run->error ?: $run->summary,
                'seconds' => $run->started_at && $run->finished_at ? (int) $run->started_at->diffInSeconds($run->finished_at, true) : null,
            ]);

        return Inertia::render('Runs/Index', [
            'runs' => $runs,
            'filters' => (object) array_filter($filters),
            'projects' => $projects->orderBy('name')->get(['public_id', 'name'])->map(fn (Project $project) => [
                'id' => $project->public_id,
                'name' => $project->name,
            ]),
        ]);
    }

    public function transcript(TestRun $run): JsonResponse
    {
        Gate::authorize('manage', $run->project);

        return response()->json($this->events($run), 200, ['Content-Disposition' => "attachment; filename=\"run-{$run->public_id}.json\""]);
    }

    public function store(Request $request, Project $project, RunCreator $creator): RedirectResponse
    {
        Gate::authorize('manage', $project);

        $data = $request->validate(['pull_request_number' => ['nullable', 'integer', 'min:1']]);
        $number = isset($data['pull_request_number']) ? (int) $data['pull_request_number'] : null;

        return redirect()->route('runs.show', $creator->start($project, $number, null, 'manual'));
    }

    public function show(TestRun $run): Response
    {
        Gate::authorize('manage', $run->project);

        return Inertia::render('Runs/Show', [
            'transcript' => $this->events($run),
            'run' => [
                ...RunPresenter::summary($run),
                'finished' => $run->status->isFinished(),
                'trigger' => $run->trigger,
                'summary' => $run->summary,
                'error' => $run->error,
                'steps' => $run->steps ?? [],
                'log' => $run->log ?? [],
                'screenshots' => collect($run->screenshots ?? [])->map(fn (string $name) => [
                    'name' => $name,
                    'url' => route('runs.screenshot', [$run, $name]),
                ]),
                'repository' => $run->project->repository,
            ],
        ]);
    }

    public function deploy(TestRun $run): RedirectResponse
    {
        Gate::authorize('manage', $run->project);
        abort_unless($run->status === RunStatus::AwaitingDeploy, 409);

        $run->update(['status' => RunStatus::Queued, 'trigger' => 'manual']);
        StartTestRun::dispatch($run);

        return back();
    }

    public function screenshot(TestRun $run, string $name): StreamedResponse
    {
        Gate::authorize('manage', $run->project);
        abort_unless(in_array($name, $run->screenshots ?? [], true), 404);

        return Storage::disk('local')->response("runs/{$run->public_id}/{$name}");
    }

    /** @return list<array<string, mixed>> */
    private function events(TestRun $run): array
    {
        return $run->events()->get()->map(fn (RunEvent $event) => [
            ...$event->payload,
            'seq' => $event->seq,
            'kind' => $event->kind,
            'at' => $event->created_at->toIso8601String(),
        ])->all();
    }
}

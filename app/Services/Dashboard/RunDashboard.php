<?php

namespace App\Services\Dashboard;

use App\Enums\RunStatus;
use App\Http\Controllers\RunPresenter;
use App\Models\TestRun;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class RunDashboard
{
    private const STAGES = [
        'awaiting_deploy' => 'Merged, not yet deployed',
        'queued' => 'Waiting for a runner',
        'running' => 'A browser is testing it',
        'passed' => 'The change works',
        'failed' => 'The change broke something',
    ];

    private const STUCK_AFTER_MINUTES = 30;

    /** @return array<string, mixed> */
    public function for(User $user): array
    {
        $day = $this->runs($user)->where('created_at', '>=', now()->subDay())->get();
        $finished = $this->runs($user)->where('finished_at', '>=', now()->subDay())->get();
        $week = $this->runs($user)->where('finished_at', '>=', now()->subWeek())->get();

        return [
            'today' => $this->today($user),
            'attention' => $this->attention($user),
            'stages' => $this->stages($user, $day),
            'hours' => $this->hours($finished),
            'failing' => $this->list($this->runs($user)->whereIn('status', [RunStatus::Failed, RunStatus::Errored, RunStatus::CouldNotTest])->where('created_at', '>=', now()->subWeek())),
            'recent' => $this->list($this->runs($user)),
            'metrics' => $this->metrics($week),
        ];
    }

    private function runs(User $user): Builder
    {
        return TestRun::query()->whereIn('project_id', $user->projects()->select('id'));
    }

    /** @return array{deployed: int, passed: int, failed: int, couldNotTest: int} */
    private function today(User $user): array
    {
        $since = now()->subDay();
        $finished = $this->runs($user)->where('finished_at', '>=', $since)->get(['status']);

        return [
            'deployed' => $this->runs($user)
                ->where('started_at', '>=', $since)
                ->whereNotNull('pull_request_number')
                ->get(['project_id', 'pull_request_number'])
                ->unique(fn (TestRun $run) => "{$run->project_id}:{$run->pull_request_number}")
                ->count(),
            'passed' => $finished->where('status', RunStatus::Passed)->count(),
            'failed' => $finished->where('status', RunStatus::Failed)->count(),
            'couldNotTest' => $finished->whereIn('status', [RunStatus::CouldNotTest, RunStatus::Errored])->count(),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function attention(User $user): array
    {
        return $this->list(
            $this->runs($user)->where(fn (Builder $query) => $query
                ->where('status', RunStatus::AwaitingDeploy)
                ->orWhere(fn (Builder $stuck) => $stuck
                    ->whereIn('status', [RunStatus::Queued, RunStatus::Running])
                    ->where('updated_at', '<', now()->subMinutes(self::STUCK_AFTER_MINUTES))))
        );
    }

    /**
     * @param  Collection<int, TestRun>  $day
     * @return list<array{status: string, note: string, day: int, now: int}>
     */
    private function stages(User $user, Collection $day): array
    {
        $current = $this->runs($user)->get(['status'])->countBy(fn (TestRun $run) => $run->status->value);

        return collect(self::STAGES)->map(fn (string $note, string $status) => [
            'status' => $status,
            'note' => $note,
            'day' => $day->filter(fn (TestRun $run) => $run->status->value === $status)->count(),
            'now' => (int) $current->get($status, 0),
        ])->values()->all();
    }

    /**
     * @param  Collection<int, TestRun>  $finished
     * @return list<array{hour: string, passed: int, failed: int, other: int}>
     */
    private function hours(Collection $finished): array
    {
        $start = now()->startOfHour()->subHours(23);

        return collect(range(0, 23))->map(function (int $offset) use ($start, $finished) {
            $hour = $start->copy()->addHours($offset);
            $runs = $finished->filter(fn (TestRun $run) => $run->finished_at->isSameHour($hour));

            return [
                'hour' => $hour->toIso8601String(),
                'passed' => $runs->where('status', RunStatus::Passed)->count(),
                'failed' => $runs->where('status', RunStatus::Failed)->count(),
                'other' => $runs->whereIn('status', [RunStatus::CouldNotTest, RunStatus::Errored])->count(),
            ];
        })->all();
    }

    /** @return list<array<string, mixed>> */
    private function list(Builder $query): array
    {
        return $query->with('project:id,name,public_id')->latest('id')->limit(10)->get()
            ->map(fn (TestRun $run) => [
                ...RunPresenter::summary($run),
                'reason' => $run->error ?: $run->summary,
                'finishedAt' => $run->finished_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * @param  Collection<int, TestRun>  $week
     * @return array<string, mixed>
     */
    private function metrics(Collection $week): array
    {
        $durations = $week
            ->filter(fn (TestRun $run) => $run->started_at !== null)
            ->map(fn (TestRun $run) => (int) $run->started_at->diffInSeconds($run->finished_at, true))
            ->sort()
            ->values();
        $percentile = fn (float $share): ?int => $durations->isEmpty() ? null : $durations[(int) ceil($share * $durations->count()) - 1];
        $judged = $week->whereIn('status', [RunStatus::Passed, RunStatus::Failed]);

        return [
            'median' => $percentile(0.5),
            'p95' => $percentile(0.95),
            'runs' => $week->count(),
            'passRate' => $judged->isEmpty() ? null : (int) round($judged->where('status', RunStatus::Passed)->count() / $judged->count() * 100),
            'reasons' => $week
                ->whereIn('status', [RunStatus::Failed, RunStatus::Errored, RunStatus::CouldNotTest])
                ->countBy(fn (TestRun $run) => mb_strimwidth((string) ($run->error ?: $run->summary ?: 'No reason recorded'), 0, 90, '…'))
                ->sortDesc()
                ->take(5)
                ->map(fn (int $count, string $reason) => ['reason' => $reason, 'count' => $count])
                ->values()
                ->all(),
        ];
    }
}

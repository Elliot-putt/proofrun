<?php

namespace App\Actions\Dashboard;

use App\Actions\Costs\SummariseSpend;
use App\Data\Dashboard\DashboardData;
use App\Data\Dashboard\HourData;
use App\Data\Dashboard\MetricsData;
use App\Data\Dashboard\ReasonData;
use App\Data\Dashboard\StageData;
use App\Data\Dashboard\TodayData;
use App\Data\Runs\RunSummaryData;
use App\Enums\RunStatus;
use App\Models\TestRun;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

readonly class BuildDashboard
{
    private const STAGES = [RunStatus::AwaitingDeploy, RunStatus::Queued, RunStatus::Running, RunStatus::Passed, RunStatus::Failed];

    private const STUCK_AFTER_MINUTES = 30;

    private const LIST_LENGTH = 10;

    public function __construct(private SummariseSpend $spend)
    {
    }

    public function handle(User $user): DashboardData
    {
        $week = $this->runs($user)
            ->where('finished_at', '>=', now()->subWeek())
            ->get(['id', 'status', 'started_at', 'finished_at', 'error', 'summary']);
        $day = $week->filter(fn (TestRun $run) => $run->finished_at->isAfter(now()->subDay()));

        return new DashboardData(
            today: $this->today($user, $day),
            attention: $this->list($this->needingAttention($user)),
            stages: $this->stages($user),
            hours: $this->hours($day),
            failing: $this->list($this->runs($user)->unsuccessful()->where('created_at', '>=', now()->subWeek())),
            recent: $this->list($this->runs($user)),
            metrics: $this->metrics($week),
            spend: $this->spend->forUser($user),
        );
    }

    private function runs(User $user): Builder
    {
        return TestRun::query()->forUser($user);
    }

    /** @param EloquentCollection<int, TestRun> $day */
    private function today(User $user, EloquentCollection $day): TodayData
    {
        return new TodayData(
            deployed: $this->runs($user)
                ->where('started_at', '>=', now()->subDay())
                ->whereNotNull('pull_request_number')
                ->distinct()
                ->get(['project_id', 'pull_request_number'])
                ->count(),
            passed: $day->where('status', RunStatus::Passed)->count(),
            failed: $day->where('status', RunStatus::Failed)->count(),
            couldNotTest: $day->whereIn('status', RunStatus::untested())->count(),
            skipped: $day->where('status', RunStatus::Skipped)->count(),
        );
    }

    private function needingAttention(User $user): Builder
    {
        return $this->runs($user)->where(fn (Builder $query) => $query
            ->where('status', RunStatus::AwaitingDeploy)
            ->orWhere(fn (Builder $stuck) => $stuck
                ->whereIn('status', RunStatus::inProgress())
                ->where('updated_at', '<', now()->subMinutes(self::STUCK_AFTER_MINUTES))));
    }

    /** @return list<StageData> */
    private function stages(User $user): array
    {
        $now = $this->countByStatus($this->runs($user));
        $day = $this->countByStatus($this->runs($user)->where('created_at', '>=', now()->subDay()));

        return collect(self::STAGES)
            ->map(fn (RunStatus $status) => new StageData(
                status: $status,
                note: (string) $status->note(),
                day: (int) $day->get($status->value, 0),
                now: (int) $now->get($status->value, 0),
            ))
            ->all();
    }

    /** @return Collection<string, int> */
    private function countByStatus(Builder $runs): Collection
    {
        return $runs->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
    }

    /**
     * @param  EloquentCollection<int, TestRun>  $day
     * @return list<HourData>
     */
    private function hours(EloquentCollection $day): array
    {
        $start = now()->startOfHour()->subHours(23);
        $byHour = $day->groupBy(fn (TestRun $run) => $run->finished_at->copy()->startOfHour()->toIso8601String());

        return collect(range(0, 23))
            ->map(fn (int $offset) => $start->copy()->addHours($offset)->toIso8601String())
            ->map(fn (string $hour) => new HourData(
                hour: $hour,
                passed: $byHour->get($hour, collect())->where('status', RunStatus::Passed)->count(),
                failed: $byHour->get($hour, collect())->where('status', RunStatus::Failed)->count(),
                other: $byHour->get($hour, collect())->whereIn('status', RunStatus::untested())->count(),
            ))
            ->all();
    }

    /** @return list<RunSummaryData> */
    private function list(Builder $runs): array
    {
        return $runs->with(['project:id,name,public_id', 'charge'])
            ->latest('id')
            ->limit(self::LIST_LENGTH)
            ->get()
            ->map(fn (TestRun $run) => RunSummaryData::fromModel($run))
            ->all();
    }

    /** @param EloquentCollection<int, TestRun> $week */
    private function metrics(EloquentCollection $week): MetricsData
    {
        $durations = $week->map(fn (TestRun $run) => $run->durationInSeconds())->filter(fn (?int $seconds) => $seconds !== null)->sort()->values();
        $percentile = fn (float $share): ?int => $durations->get((int) ceil($share * $durations->count()) - 1);
        $judged = $week->whereIn('status', [RunStatus::Passed, RunStatus::Failed]);

        return new MetricsData(
            median: $percentile(0.5),
            p95: $percentile(0.95),
            runs: $week->count(),
            passRate: $judged->isEmpty() ? null : (int) round($judged->where('status', RunStatus::Passed)->count() / $judged->count() * 100),
            reasons: $week
                ->whereIn('status', RunStatus::unsuccessful())
                ->countBy(fn (TestRun $run) => Str::limit($run->reason() ?: 'No reason recorded', 89, '…'))
                ->sortDesc()
                ->take(5)
                ->map(fn (int $count, string $reason) => new ReasonData($reason, $count))
                ->values()
                ->all(),
        );
    }
}

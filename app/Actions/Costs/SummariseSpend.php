<?php

namespace App\Actions\Costs;

use App\Data\Costs\CostData;
use App\Data\Costs\SpendData;
use App\Models\AiCharge;
use App\Models\Project;
use App\Models\TestRun;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

readonly class SummariseSpend
{
    private const TOTALS = 'count(*) as sessions, count(cost_usd) as priced, sum(cost_usd * usd_to_gbp) as pounds';

    public function forUser(User $user): SpendData
    {
        return $this->spend(AiCharge::query()->whereIn('project_id', $user->projects()->select('id')));
    }

    public function forProject(Project $project): SpendData
    {
        return $this->spend(AiCharge::query()->where('project_id', $project->id));
    }

    public function fixesFor(TestRun $run): CostData
    {
        return $this->total(AiCharge::query()->where('test_run_id', $run->id)->whereNotNull('fix_attempt_id'));
    }

    /** @return Collection<string, CostData> Keyed by the project's public id. */
    public function byProject(User $user): Collection
    {
        return $user->projects()->get()->mapWithKeys(fn (Project $project) => [
            $project->public_id => $this->total(AiCharge::query()->where('project_id', $project->id)),
        ]);
    }

    /** @param Builder<AiCharge> $charges */
    private function spend(Builder $charges): SpendData
    {
        return new SpendData(
            week: $this->total($charges->clone()->where('created_at', '>=', now()->subWeek())),
            allTime: $this->total($charges),
        );
    }

    /** @param Builder<AiCharge> $charges */
    private function total(Builder $charges): CostData
    {
        $totals = $charges->toBase()->selectRaw(self::TOTALS)->first();

        return new CostData(
            pounds: $totals->priced > 0 ? (float) $totals->pounds : null,
            sessions: (int) $totals->sessions,
            unknown: (int) $totals->sessions - (int) $totals->priced,
        );
    }
}

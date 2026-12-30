<?php

namespace App\Actions\Runs;

use App\Data\Runs\RunFiltersData;
use App\Data\Runs\RunSummaryData;
use App\Enums\RunStatus;
use App\Models\TestRun;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

readonly class ListRuns
{
    private const PER_PAGE = 50;

    /** @return LengthAwarePaginator<int, RunSummaryData> */
    public function handle(User $user, RunFiltersData $filters): LengthAwarePaginator
    {
        $statuses = $this->statuses($filters);

        return TestRun::query()
            ->forUser($user)
            ->with(['project:id,name,public_id', 'charge'])
            ->when($statuses->isNotEmpty(), fn (Builder $query) => $query->whereIn('status', $statuses))
            ->when($filters->sinceTime(), fn (Builder $query, CarbonImmutable $since) => $query->where($filters->column(), '>=', $since))
            ->when($filters->hour, fn (Builder $query, string $hour) => $query->whereBetween('finished_at', [
                CarbonImmutable::parse($hour)->startOfHour(),
                CarbonImmutable::parse($hour)->endOfHour(),
            ]))
            ->when($filters->project, fn (Builder $query, string $id) => $query->whereRelation('project', 'public_id', $id))
            ->when($filters->pr, fn (Builder $query) => $query->whereNotNull('pull_request_number'))
            ->when($filters->q, fn (Builder $query, string $term) => $query->where(fn (Builder $any) => $any
                ->whereLike('pull_request_title', "%{$term}%")
                ->orWhereLike('summary', "%{$term}%")
                ->orWhereLike('error', "%{$term}%")
                ->orWhere('pull_request_number', (int) Str::chopStart($term, '#'))))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (TestRun $run) => RunSummaryData::fromModel($run));
    }

    /** @return Collection<int, string> */
    private function statuses(RunFiltersData $filters): Collection
    {
        return Str::of((string) $filters->status)
            ->explode(',')
            ->filter()
            ->flatMap(fn (string $status) => $status === 'untested' ? array_column(RunStatus::untested(), 'value') : [$status]);
    }
}

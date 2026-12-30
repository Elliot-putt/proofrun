<?php

namespace App\Actions\Fixes;

use App\Data\Runs\FixListItemData;
use App\Models\FixAttempt;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

readonly class ListFixes
{
    private const LIMIT = 100;

    /** @return Collection<int, FixListItemData> */
    public function handle(User $user, ?Project $project = null): Collection
    {
        return FixAttempt::query()
            ->with(['testRun.project:id,name', 'charge'])
            ->whereHas('testRun', fn (Builder $runs) => $runs
                ->whereIn('project_id', $project ? [$project->id] : $user->projects()->select('id')))
            ->latest('id')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (FixAttempt $attempt) => FixListItemData::fromModel($attempt));
    }
}

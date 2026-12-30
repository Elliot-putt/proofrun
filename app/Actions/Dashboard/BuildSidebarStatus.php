<?php

namespace App\Actions\Dashboard;

use App\Data\Dashboard\LatestRunData;
use App\Data\Dashboard\SidebarData;
use App\Enums\RunStatus;
use App\Models\TestRun;
use App\Models\User;

readonly class BuildSidebarStatus
{
    public function __construct(private CheckSetup $setup)
    {
    }

    public function handle(User $user): SidebarData
    {
        $counts = TestRun::query()
            ->forUser($user)
            ->whereIn('status', [RunStatus::AwaitingDeploy, ...RunStatus::inProgress()])
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $latest = TestRun::query()->forUser($user)->latest('id')->first();
        $setup = $this->setup->handle($user);

        return new SidebarData(
            running: (int) $counts->get(RunStatus::Running->value, 0),
            queued: (int) $counts->get(RunStatus::Queued->value, 0),
            waiting: (int) $counts->get(RunStatus::AwaitingDeploy->value, 0),
            failed: TestRun::query()->forUser($user)->where('status', RunStatus::Failed)->where('finished_at', '>=', now()->subDay())->count(),
            runner: $setup->runner,
            model: $setup->ai,
            github: $setup->github,
            latest: $latest ? LatestRunData::fromModel($latest) : null,
        );
    }
}

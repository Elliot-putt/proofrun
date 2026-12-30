<?php

namespace App\Contracts;

use App\Data\Integrations\FixJobData;
use App\Data\Integrations\FixStateData;
use App\Data\Integrations\RunnerJobData;
use App\Data\Integrations\RunnerStateData;
use App\Data\Integrations\TranscriptEventData;
use App\Integrations\Runner\RunnerEndpoint;
use Illuminate\Support\Collection;

interface Runner
{
    public function start(RunnerEndpoint $endpoint, string $id, RunnerJobData $job): void;

    public function startFix(RunnerEndpoint $endpoint, string $id, FixJobData $job): void;

    public function fixStatus(RunnerEndpoint $endpoint, string $id): ?FixStateData;

    public function status(RunnerEndpoint $endpoint, string $id): ?RunnerStateData;

    /** @return Collection<int, TranscriptEventData> */
    public function transcript(RunnerEndpoint $endpoint, string $id, int $after): Collection;

    public function screenshot(RunnerEndpoint $endpoint, string $id, string $name): ?string;

    public function forget(RunnerEndpoint $endpoint, string $id): void;
}

<?php

namespace App\Enums;

enum RunStatus: string
{
    case AwaitingDeploy = 'awaiting_deploy';
    case Queued = 'queued';
    case Running = 'running';
    case Passed = 'passed';
    case Failed = 'failed';
    case Skipped = 'skipped';
    case CouldNotTest = 'could_not_test';
    case Errored = 'errored';

    public function isFinished(): bool
    {
        return in_array($this, [self::Passed, self::Failed, self::Skipped, self::CouldNotTest, self::Errored], true);
    }

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}

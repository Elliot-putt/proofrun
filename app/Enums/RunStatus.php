<?php

namespace App\Enums;

use Illuminate\Support\Str;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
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

    /** @return list<self> */
    public static function verdicts(): array
    {
        return [self::Passed, self::Failed, self::Skipped, self::CouldNotTest];
    }

    /** @return list<self> */
    public static function untested(): array
    {
        return [self::CouldNotTest, self::Errored];
    }

    /** @return list<self> */
    public static function unsuccessful(): array
    {
        return [self::Failed, ...self::untested()];
    }

    /** @return list<self> */
    public static function inProgress(): array
    {
        return [self::Queued, self::Running];
    }

    public function isFinished(): bool
    {
        return $this === self::Errored || in_array($this, self::verdicts(), true);
    }

    public function label(): string
    {
        return Str::of($this->value)->replace('_', ' ')->ucfirst()->value();
    }

    public function note(): ?string
    {
        return match ($this) {
            self::AwaitingDeploy => 'Merged, not yet deployed',
            self::Queued => 'Waiting for a runner',
            self::Running => 'A browser is testing it',
            self::Passed => 'The change works',
            self::Failed => 'The change broke something',
            self::Skipped => 'Nothing a person could see changed',
            self::CouldNotTest => 'Something got in the way',
            default => null,
        };
    }
}

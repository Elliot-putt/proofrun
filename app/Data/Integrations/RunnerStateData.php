<?php

namespace App\Data\Integrations;

use App\Enums\RunStatus;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\Hidden;

#[Hidden]
class RunnerStateData extends Data
{
    /**
     * @param  list<array{title: string, status: string, detail: string, screenshot: string|null}>  $steps
     * @param  list<array{at: string, type: string, text: string}>  $log
     * @param  list<string>  $screenshots
     * @param  list<TokenUsageData>  $usage
     */
    public function __construct(
        public string $status,
        public ?RunStatus $verdict,
        public string $summary,
        public array $steps,
        public array $log,
        public array $screenshots,
        public ?string $error,
        public array $usage = [],
    ) {
    }

    /** @param array<string, mixed> $state */
    public static function fromRunner(array $state): self
    {
        $verdict = RunStatus::tryFrom((string) data_get($state, 'result.verdict'));

        return new self(
            status: (string) data_get($state, 'status'),
            verdict: in_array($verdict, RunStatus::verdicts(), true) ? $verdict : null,
            summary: self::text(data_get($state, 'result.summary'), 'summary'),
            steps: collect(data_get($state, 'result.steps'))
                ->filter(fn (mixed $step) => is_array($step))
                ->take(config('proofrun.limits.steps'))
                ->map(fn (array $step) => [
                    'title' => self::text(data_get($step, 'title'), 'title'),
                    'status' => self::text(data_get($step, 'status'), 'label'),
                    'detail' => self::text(data_get($step, 'detail'), 'detail'),
                    'screenshot' => is_string(data_get($step, 'screenshot')) ? self::text($step['screenshot'], 'title') : null,
                ])
                ->values()
                ->all(),
            log: collect(data_get($state, 'log'))
                ->filter(fn (mixed $entry) => is_array($entry))
                ->take(-config('proofrun.limits.log_entries'))
                ->map(fn (array $entry) => [
                    'at' => self::text(data_get($entry, 'at'), 'label'),
                    'type' => self::text(data_get($entry, 'type'), 'label'),
                    'text' => self::text(data_get($entry, 'text'), 'log'),
                ])
                ->values()
                ->all(),
            screenshots: collect(data_get($state, 'screenshots'))
                ->filter(fn (mixed $name) => is_string($name))
                ->take(config('proofrun.limits.screenshots'))
                ->values()
                ->all(),
            error: is_string(data_get($state, 'error')) ? self::text($state['error'], 'error') : null,
            usage: TokenUsageData::listFromRunner(data_get($state, 'usage')),
        );
    }

    public function isRunning(): bool
    {
        return $this->status === 'running';
    }

    public function hasVerdict(): bool
    {
        return $this->status === 'finished' && $this->verdict !== null;
    }

    private static function text(mixed $value, string $limit): string
    {
        return is_scalar($value) ? Str::limit((string) $value, config("proofrun.limits.text.{$limit}"), '') : '';
    }
}

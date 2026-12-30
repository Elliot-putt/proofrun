<?php

namespace App\Services\Runs;

use App\Models\TestRun;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

class FixPromptBuilder
{
    public function system(): string
    {
        return trim(View::make('prompts.fix.system')->render());
    }

    /** @param list<string> $files */
    public function build(TestRun $run, array $files): string
    {
        $delimiter = 'report_'.Str::lower(Str::random(16));
        $clean = fn (mixed $text) => Str::of((string) $text)->replace($delimiter, '', false)->squish()->value();

        return trim(View::make('prompts.fix.task', [
            'delimiter' => $delimiter,
            'title' => $clean($run->pull_request_title),
            'summary' => $clean($run->summary),
            'steps' => collect($run->steps)->map(fn (array $step) => [
                'status' => $clean(data_get($step, 'status')),
                'title' => $clean(data_get($step, 'title')),
                'detail' => $clean(data_get($step, 'detail')),
            ])->all(),
            'files' => array_map($clean, $files),
        ])->render());
    }
}

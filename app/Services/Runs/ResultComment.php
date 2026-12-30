<?php

namespace App\Services\Runs;

use App\Models\TestRun;
use Illuminate\Support\Str;

class ResultComment
{
    public function for(TestRun $run): string
    {
        $steps = collect($run->steps)
            ->map(fn (array $step) => $this->step($step))
            ->implode("\n");

        $report = Str::limit(
            "### Proofrun: {$run->status->label()}\n\n{$this->plain((string) $run->summary)}\n\n{$steps}",
            config('proofrun.limits.comment'),
            '…',
        );

        return "{$report}\n\n[Full report and screenshots](".route('runs.show', $run).')';
    }

    /** @param array<string, mixed> $step */
    private function step(array $step): string
    {
        $status = $this->plain((string) data_get($step, 'status', '?'));
        $title = $this->plain((string) data_get($step, 'title'));
        $detail = data_get($step, 'status') === 'failed' ? ': '.$this->plain((string) data_get($step, 'detail')) : '';

        return "- **{$status}** {$title}{$detail}";
    }

    private function plain(string $text): string
    {
        return Str::of(strip_tags($text))
            ->replaceMatches('/!?\[([^\]]*)\]\s*(\([^)]*\)|\[[^\]]*\])/', '$1')
            ->replaceMatches('/(?:[a-z][a-z0-9+.-]*:\/\/|www\.)\S+/i', '(link removed)')
            ->replace(['<', '>'], '')
            ->replace('@', "@\u{200B}")
            ->squish()
            ->value();
    }
}

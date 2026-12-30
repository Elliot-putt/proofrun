<?php

namespace App\Jobs;

use App\Actions\Runs\PruneScreenshots;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PruneRunScreenshots implements ShouldQueue
{
    use Queueable;

    public function handle(PruneScreenshots $prune): void
    {
        $prune->handle();
    }
}

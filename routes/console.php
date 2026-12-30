<?php

use App\Jobs\PruneRunScreenshots;
use App\Models\RunEvent;
use Illuminate\Support\Facades\Schedule;

Schedule::command('model:prune', ['--model' => [RunEvent::class]])->daily();
Schedule::job(new PruneRunScreenshots())->daily();

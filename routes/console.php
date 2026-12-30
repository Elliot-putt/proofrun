<?php

use App\Models\RunEvent;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('standup:summary', function () {
    $this->call('App\Commands\StandupSummaryCommand');
})->purpose('Generate a standup summary for the day');

Schedule::command('model:prune', ['--model' => [RunEvent::class]])->daily();

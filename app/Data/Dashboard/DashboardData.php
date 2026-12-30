<?php

namespace App\Data\Dashboard;

use App\Data\Costs\SpendData;
use App\Data\Runs\RunSummaryData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class DashboardData extends Data
{
    /**
     * @param  RunSummaryData[]  $attention
     * @param  StageData[]  $stages
     * @param  HourData[]  $hours
     * @param  RunSummaryData[]  $failing
     * @param  RunSummaryData[]  $recent
     */
    public function __construct(
        public TodayData $today,
        public array $attention,
        public array $stages,
        public array $hours,
        public array $failing,
        public array $recent,
        public MetricsData $metrics,
        public SpendData $spend,
    ) {
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'project_id',
    'test_run_id',
    'fix_attempt_id',
    'model',
    'input_tokens',
    'output_tokens',
    'reasoning_tokens',
    'cache_read_tokens',
    'cache_write_tokens',
    'cost_usd',
    'usd_to_gbp',
])]
class AiCharge extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['cost_usd' => 'float', 'usd_to_gbp' => 'float'];
    }

    public function pounds(): ?float
    {
        return $this->cost_usd === null ? null : $this->cost_usd * $this->usd_to_gbp;
    }
}

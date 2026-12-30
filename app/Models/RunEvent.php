<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

#[Fillable(['seq', 'kind', 'payload', 'created_at'])]
class RunEvent extends Model
{
    use Prunable;

    public const UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['payload' => 'encrypted:array'];
    }

    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(config('proofrun.transcript_days')));
    }
}

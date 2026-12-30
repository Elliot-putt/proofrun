<?php

namespace App\Models;

use App\Enums\FixStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['status', 'base_sha', 'summary', 'changes', 'branch', 'pull_request_number', 'pull_request_url', 'error'])]
class FixAttempt extends Model
{
    use HasUlids;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => FixStatus::class, 'changes' => 'encrypted:array', 'pull_request_number' => 'integer'];
    }

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function charge(): HasOne
    {
        return $this->hasOne(AiCharge::class);
    }

    public function testRun(): BelongsTo
    {
        return $this->belongsTo(TestRun::class);
    }
}

<?php

namespace App\Models;

use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use Database\Factories\TestRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'status',
    'trigger',
    'pull_request_number',
    'pull_request_title',
    'commit_sha',
    'summary',
    'steps',
    'log',
    'screenshots',
    'error',
    'started_at',
    'finished_at',
])]
class TestRun extends Model
{
    /** @use HasFactory<TestRunFactory> */
    use HasFactory;
    use HasUlids;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => RunStatus::class,
            'trigger' => RunTrigger::class,
            'steps' => 'array',
            'log' => 'array',
            'screenshots' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function events(): HasMany
    {
        return $this->hasMany(RunEvent::class)->orderBy('seq');
    }

    public function fix(): HasOne
    {
        return $this->hasOne(FixAttempt::class)->latestOfMany();
    }

    public function charge(): HasOne
    {
        return $this->hasOne(AiCharge::class)->whereNull('fix_attempt_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    #[Scope]
    protected function forUser(Builder $query, User $user): void
    {
        $query->whereIn('project_id', $user->projects()->select('id'));
    }

    #[Scope]
    protected function unsuccessful(Builder $query): void
    {
        $query->whereIn('status', RunStatus::unsuccessful());
    }

    public function reason(): ?string
    {
        return $this->error ?: $this->summary;
    }

    public function shortCommit(): ?string
    {
        return $this->commit_sha ? Str::limit($this->commit_sha, 7, '') : null;
    }

    public function durationInSeconds(): ?int
    {
        return $this->started_at && $this->finished_at
            ? (int) $this->started_at->diffInSeconds($this->finished_at, true)
            : null;
    }

    public function screenshotDirectory(): string
    {
        return "runs/{$this->public_id}";
    }
}

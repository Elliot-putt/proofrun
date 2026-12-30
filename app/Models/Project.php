<?php

namespace App\Models;

use App\Enums\DraftStatus;
use Database\Factories\ProjectFactory;
use Illuminate\Auth\Authenticatable as AuthenticatableModel;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'repository',
    'installation_id',
    'deploy_branch',
    'app_url',
    'instructions',
    'allowed_hosts',
    'ai_connection_id',
    'enabled',
    'comment_on_pull_request',
    'instructions_status',
    'instructions_draft',
    'instructions_error',
    'slack_channel',
    'auto_fix',
])]
class Project extends Model implements Authenticatable
{
    use AuthenticatableModel;
    use HasApiTokens;
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;
    use HasUlids;

    /** @var array<string, mixed> */
    protected $attributes = ['auto_fix' => true];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'comment_on_pull_request' => 'boolean', 'auto_fix' => 'boolean', 'installation_id' => 'integer', 'instructions_status' => DraftStatus::class];
    }

    /** @return list<string> */
    /** Keeps a project token's rate limit apart from the user with the same id. */
    public function getAuthIdentifier(): string
    {
        return 'project-'.$this->getKey();
    }

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function aiConnection(): BelongsTo
    {
        return $this->belongsTo(AiConnection::class);
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(ProjectCredential::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(TestRun::class);
    }

    /** @return list<string> */
    public function discardInstructionDraft(): void
    {
        $this->fill(['instructions_status' => null, 'instructions_draft' => null, 'instructions_error' => null]);
    }

    public function preferredAiConnection(): ?AiConnection
    {
        return $this->aiConnection ?? $this->user->aiConnections()->latest('id')->first();
    }

    public function allowedHostList(): array
    {
        $host = Str::lower((string) parse_url($this->app_url, PHP_URL_HOST));
        $twin = Str::startsWith($host, 'www.') ? Str::after($host, 'www.') : "www.{$host}";

        return collect(preg_split('/[\s,]+/', Str::lower((string) $this->allowed_hosts), -1, PREG_SPLIT_NO_EMPTY))
            ->when(Str::contains($host, '.'), fn (Collection $hosts) => $hosts->prepend($twin))
            ->unique()
            ->values()
            ->all();
    }
}

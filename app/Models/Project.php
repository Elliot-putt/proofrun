<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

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
    'deploy_token_hash',
])]
#[Hidden(['deploy_token_hash'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;
    use HasUlids;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'comment_on_pull_request' => 'boolean', 'installation_id' => 'integer'];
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

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function newDeployToken(): string
    {
        return 'pr_'.Str::random(40);
    }
}

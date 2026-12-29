<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Project extends Model
{
    use HasFactory;
    use HasUlids;

    protected $guarded = [];

    protected $hidden = ['deploy_token_hash'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'comment_on_pull_request' => 'boolean', 'installation_id' => 'integer'];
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
    public function allowedHostList(): array
    {
        $listed = preg_split('/[\s,]+/', strtolower((string) $this->allowed_hosts), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $host = strtolower((string) parse_url($this->app_url, PHP_URL_HOST));
        $twin = str_starts_with($host, 'www.') ? substr($host, 4) : "www.{$host}";

        return array_values(array_unique(str_contains($host, '.') ? [$twin, ...$listed] : $listed));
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

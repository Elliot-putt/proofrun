<?php

namespace App\Models;

use App\Enums\AiProvider;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['provider', 'model', 'api_key', 'region'])]
#[Hidden(['api_key'])]
class AiConnection extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['provider' => AiProvider::class, 'api_key' => 'encrypted'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function modelId(): string
    {
        return "{$this->provider->value}/{$this->model}";
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'username', 'password', 'notes'])]
#[Hidden(['password'])]
class ProjectCredential extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['username' => 'encrypted', 'password' => 'encrypted'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function secretPrefix(): string
    {
        return "CRED_{$this->id}";
    }
}

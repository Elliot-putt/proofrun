<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('github_apps')]
#[Fillable(['app_id', 'slug', 'client_id', 'client_secret', 'private_key', 'webhook_secret'])]
#[Hidden(['client_secret', 'private_key', 'webhook_secret'])]
class GitHubApp extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['client_secret' => 'encrypted', 'private_key' => 'encrypted', 'webhook_secret' => 'encrypted'];
    }

    public function installationUrl(): string
    {
        return "https://github.com/apps/{$this->slug}/installations/new";
    }
}

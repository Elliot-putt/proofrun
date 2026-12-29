<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GitHubApp extends Model
{
    protected $table = 'github_apps';

    protected $guarded = [];

    protected $hidden = ['client_secret', 'private_key', 'webhook_secret'];

    protected function casts(): array
    {
        return ['client_secret' => 'encrypted', 'private_key' => 'encrypted', 'webhook_secret' => 'encrypted'];
    }
}

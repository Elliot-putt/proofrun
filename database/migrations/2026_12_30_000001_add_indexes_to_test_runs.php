<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('test_runs', function (Blueprint $table) {
            $table->index(['project_id', 'status']);
            $table->index(['project_id', 'commit_sha']);
            $table->index('finished_at');
        });
    }

    public function down(): void
    {
        Schema::table('test_runs', function (Blueprint $table) {
            $table->dropIndex(['project_id', 'status']);
            $table->dropIndex(['project_id', 'commit_sha']);
            $table->dropIndex(['finished_at']);
        });
    }
};

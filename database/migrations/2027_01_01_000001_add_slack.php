<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('slack_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('bot_token');
            $table->string('workspace');
            $table->timestamps();
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->string('slack_channel', 100)->nullable();
        });

        Schema::table('test_runs', function (Blueprint $table) {
            $table->timestamp('slack_posted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('test_runs', fn (Blueprint $table) => $table->dropColumn('slack_posted_at'));
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('slack_channel'));
        Schema::dropIfExists('slack_connections');
    }
};

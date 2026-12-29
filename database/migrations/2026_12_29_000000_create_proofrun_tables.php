<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
            $table->unsignedBigInteger('github_id')->nullable()->unique();
            $table->string('github_login')->nullable();
            $table->text('github_token')->nullable();
            $table->text('github_refresh_token')->nullable();
            $table->timestamp('github_token_expires_at')->nullable();
        });

        Schema::create('github_apps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('app_id');
            $table->string('slug');
            $table->string('client_id');
            $table->text('client_secret');
            $table->text('private_key');
            $table->text('webhook_secret')->nullable();
            $table->timestamps();
        });

        Schema::create('cloud_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('auth_type');
            $table->text('access_token');
            $table->text('refresh_token')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('account_id')->nullable();
            $table->string('account_name')->nullable();
            $table->string('runner_url')->nullable();
            $table->text('runner_secret')->nullable();
            $table->string('runner_status')->default('not_deployed');
            $table->text('runner_error')->nullable();
            $table->timestamp('deployed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider');
            $table->string('model');
            $table->text('api_key')->nullable();
            $table->string('region')->nullable();
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ai_connection_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('repository')->index();
            $table->unsignedBigInteger('installation_id');
            $table->string('deploy_branch');
            $table->string('app_url', 2048);
            $table->text('instructions')->nullable();
            $table->string('deploy_token_hash', 64)->unique();
            $table->boolean('enabled')->default(true);
            $table->boolean('comment_on_pull_request')->default(true);
            $table->timestamps();
        });

        Schema::create('project_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('username');
            $table->text('password');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'name']);
        });

        Schema::create('test_runs', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('status')->index();
            $table->string('trigger');
            $table->unsignedInteger('pull_request_number')->nullable();
            $table->string('pull_request_title')->nullable();
            $table->string('commit_sha', 64)->nullable();
            $table->text('summary')->nullable();
            $table->json('steps')->nullable();
            $table->json('log')->nullable();
            $table->json('screenshots')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_runs');
        Schema::dropIfExists('project_credentials');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('ai_connections');
        Schema::dropIfExists('cloud_connections');
        Schema::dropIfExists('github_apps');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['github_id', 'github_login', 'github_token', 'github_refresh_token', 'github_token_expires_at']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->boolean('auto_fix')->default(false);
        });

        Schema::create('fix_attempts', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('test_run_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->string('base_sha', 40)->nullable();
            $table->text('summary')->nullable();
            $table->longText('changes')->nullable();
            $table->string('branch')->nullable();
            $table->unsignedInteger('pull_request_number')->nullable();
            $table->string('pull_request_url')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fix_attempts');
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('auto_fix'));
    }
};

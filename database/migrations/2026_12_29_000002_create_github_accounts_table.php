<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    private const COLUMNS = ['github_id', 'github_login', 'github_token', 'github_refresh_token', 'github_token_expires_at'];

    public function up(): void
    {
        Schema::create('github_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('github_id')->unique();
            $table->string('login');
            $table->text('token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamps();
        });

        foreach (DB::table('users')->whereNotNull('github_id')->get() as $user) {
            DB::table('github_accounts')->insert([
                'user_id' => $user->id,
                'github_id' => $user->github_id,
                'login' => (string) $user->github_login,
                'token' => $user->github_token,
                'refresh_token' => $user->github_refresh_token,
                'token_expires_at' => $user->github_token_expires_at,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['github_id']);
            $table->dropColumn(self::COLUMNS);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('github_id')->nullable()->unique();
            $table->string('github_login')->nullable();
            $table->text('github_token')->nullable();
            $table->text('github_refresh_token')->nullable();
            $table->timestamp('github_token_expires_at')->nullable();
        });

        Schema::drop('github_accounts');
    }
};

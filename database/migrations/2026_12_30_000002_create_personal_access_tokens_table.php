<?php

use App\Models\Project;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });

        DB::table('projects')->orderBy('id')->each(function (object $project) {
            DB::table('personal_access_tokens')->insert([
                'tokenable_type' => (new Project())->getMorphClass(),
                'tokenable_id' => $project->id,
                'name' => 'deploy',
                'token' => $project->deploy_token_hash,
                'abilities' => json_encode(['deploy']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropUnique(['deploy_token_hash']);
            $table->dropColumn('deploy_token_hash');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('deploy_token_hash', 64)->nullable()->unique();
        });

        Schema::dropIfExists('personal_access_tokens');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('instructions_status')->nullable();
            $table->text('instructions_draft')->nullable();
            $table->text('instructions_error')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['instructions_status', 'instructions_draft', 'instructions_error']);
        });
    }
};

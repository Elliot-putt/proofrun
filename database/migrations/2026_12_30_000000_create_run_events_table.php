<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('run_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_run_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('seq');
            $table->string('kind', 20);
            $table->longText('payload');
            $table->timestamp('created_at')->index();
            $table->unique(['test_run_id', 'seq']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('run_events');
    }
};

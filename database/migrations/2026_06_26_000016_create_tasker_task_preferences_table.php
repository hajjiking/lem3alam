<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasker_task_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tasker_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->boolean('is_saved')->default(false);
            $table->timestamp('dismissed_at')->nullable();
            $table->timestamp('last_notified_at')->nullable();
            $table->timestamps();

            $table->unique(['tasker_id', 'task_id']);
            $table->index(['tasker_id', 'is_saved']);
            $table->index(['tasker_id', 'dismissed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasker_task_preferences');
    }
};


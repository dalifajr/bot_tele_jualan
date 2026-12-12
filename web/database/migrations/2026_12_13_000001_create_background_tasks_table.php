<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('background_tasks')) {
            return;
        }

        Schema::create('background_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 64)->unique();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('type', 64)->index();
            $table->string('title', 180);
            $table->string('subtitle', 255)->nullable();
            $table->string('status', 24)->default('running')->index(); // running | completed | failed
            $table->unsignedTinyInteger('progress')->nullable(); // 0-100 or null = indeterminate
            $table->string('step_message', 500)->nullable();
            $table->string('action_url', 500)->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('dismissed_at')->nullable()->index();
            $table->timestamps();

            $table->index(['user_id', 'status', 'dismissed_at'], 'bg_tasks_user_status_dismissed_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('background_tasks');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // the client
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('slug', 120)->unique();
            $table->string('title', 120);
            $table->text('description');
            $table->string('budget_type', 10);                 // fixed | hourly
            $table->char('currency', 3);
            $table->decimal('budget_min', 12, 2);              // the fixed amount, or "from" per hour
            $table->decimal('budget_max', 12, 2)->nullable();  // "to" per hour; empty for fixed price
            $table->string('size', 10);
            $table->string('duration', 20);
            $table->string('experience_level', 20);
            $table->string('commitment', 20);
            $table->string('talent_scope', 20);                // worldwide | pakistan
            $table->string('screening_question', 300)->nullable();
            $table->string('status', 20)->default('open');     // open | closed | removed (by an admin)
            $table->boolean('is_featured')->default(false);
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->string('removed_reason', 500)->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('project_skill', function (Blueprint $table) {
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position')->default(0);
            $table->primary(['project_id', 'skill_id']);
        });

        Schema::create('project_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('path');                            // private disk
            $table->unsignedInteger('size');
            $table->timestamps();
        });

        Schema::create('saved_projects', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['user_id', 'project_id']);
        });
    }

    public function down(): void
    {
        foreach (['saved_projects', 'project_attachments', 'project_skill', 'projects'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

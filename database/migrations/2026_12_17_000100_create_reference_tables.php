<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->char('code', 2)->primary();
            $table->string('name', 80)->unique();
            $table->string('dial', 8);
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->char('country_code', 2)->index();
            $table->string('name', 120);
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name', 80);
            $table->string('icon', 60)->default('bi-grid');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->boolean('is_approved')->default(false)->index(); // false = typed by a user, waiting for an admin
            $table->timestamps();
        });

        Schema::create('category_skill', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'skill_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_skill');
        Schema::dropIfExists('skills');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('countries');
    }
};

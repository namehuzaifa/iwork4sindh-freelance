<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fuller freelancer profiles: who can see them, a video introduction, linked accounts, and richer work, education and portfolio entries. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('freelancer_profiles', function (Blueprint $table) {
            $table->string('visibility', 10)->default('public')->index(); // public | members | private
            $table->string('project_preference', 10)->nullable();         // short | long; null = both
            $table->string('video_id', 20)->nullable();                   // YouTube
            $table->json('links')->nullable();                            // {github: "https://github.com/…", …}
        });

        Schema::table('experiences', function (Blueprint $table) {
            $table->text('description')->nullable();
        });

        Schema::table('educations', function (Blueprint $table) {
            $table->string('area', 160)->nullable();
            $table->unsignedSmallInteger('start_year')->nullable();       // "year" is the last one, or the expected one
            $table->text('description')->nullable();
        });

        Schema::table('portfolio_items', function (Blueprint $table) {
            $table->text('description')->nullable()->change();            // formatted text did not always fit in 1000 characters
            $table->string('role', 120)->nullable();
            $table->json('skills')->nullable();
            $table->string('thumbnail')->nullable();                      // 4:3 picture for the card, cut from one of the images
            $table->json('crop')->nullable();                             // {image, x, y, w}: how it was cut, to adjust it later
        });
    }

    public function down(): void
    {
        Schema::table('portfolio_items', fn (Blueprint $table) => $table->dropColumn(['role', 'skills', 'thumbnail', 'crop']));
        Schema::table('educations', fn (Blueprint $table) => $table->dropColumn(['area', 'start_year', 'description']));
        Schema::table('experiences', fn (Blueprint $table) => $table->dropColumn('description'));
        Schema::table('freelancer_profiles', fn (Blueprint $table) => $table->dropColumn(['visibility', 'project_preference', 'video_id', 'links']));
    }
};

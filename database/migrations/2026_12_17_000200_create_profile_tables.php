<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('freelancer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 120);
            $table->string('experience_level', 20)->default('entry')->index();
            $table->text('overview');
            $table->decimal('hourly_rate', 12, 2);
            $table->char('rate_currency', 3)->default('PKR');
            $table->string('availability', 20)->default('part_time')->index();
            $table->json('online_schedule')->nullable();      // {days:[1..], start, end, timezone}
            $table->string('photo_path')->nullable();
            $table->unsignedTinyInteger('strength')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('freelancer_skill', function (Blueprint $table) {
            $table->foreignId('freelancer_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position')->default(0);
            $table->primary(['freelancer_profile_id', 'skill_id']);
        });

        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('freelancer_profile_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('description', 1000)->nullable();
            $table->string('url', 500)->nullable();
            $table->json('images')->nullable();
            $table->timestamps();
        });

        Schema::create('experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('freelancer_profile_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('company', 120);
            $table->char('country_code', 2)->nullable();
            $table->string('city', 120)->nullable();
            $table->char('started_on', 7)->nullable();        // YYYY-MM
            $table->char('ended_on', 7)->nullable();
            $table->boolean('is_current')->default(false);
            $table->timestamps();
        });

        Schema::create('educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('freelancer_profile_id')->constrained()->cascadeOnDelete();
            $table->string('school', 160);
            $table->string('degree', 160)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->timestamps();
        });

        Schema::create('certifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('freelancer_profile_id')->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('issuer', 160)->nullable();
            $table->char('issued_on', 7)->nullable();
            $table->string('file_path')->nullable();          // private disk
            $table->string('file_name')->nullable();
            $table->timestamps();
        });

        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('freelancer_profile_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('level', 20);
            $table->timestamps();
            $table->unique(['freelancer_profile_id', 'name']);
        });

        Schema::create('client_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('account_type', 20)->default('company'); // company | individual
            $table->string('display_name', 120);
            $table->string('industry', 60)->nullable();
            $table->string('company_size', 40)->nullable();
            $table->string('website', 255)->nullable();
            $table->text('about')->nullable();
            $table->string('contact_name', 120)->nullable();
            $table->string('contact_role', 120)->nullable();
            $table->string('logo_path')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['client_profiles', 'languages', 'certifications', 'educations', 'experiences', 'portfolio_items', 'freelancer_skill', 'freelancer_profiles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

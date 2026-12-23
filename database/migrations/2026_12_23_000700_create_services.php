<?php

use App\Models\FreelancerProfile;
use App\Services\ProfileStrength;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Services with packages, and the projects clients start by ordering one. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained();
            $table->string('title', 100);
            $table->string('slug', 120)->unique();
            $table->text('description');
            $table->string('currency', 3);
            $table->json('packages');                     // 1 to 3: name, description, price, days, revisions (null = unlimited), features
            $table->json('features')->nullable();         // everything the packages can include, in the order to show it
            $table->decimal('price_from', 12, 2);         // the cheapest package, for the filter and the order of the list
            $table->unsignedSmallInteger('days_from');    // the fastest one
            $table->json('skills');
            $table->text('needs')->nullable();            // what the client has to send with the order
            $table->json('faqs')->nullable();
            $table->json('images');
            $table->string('thumbnail')->nullable();
            $table->string('status', 20)->default('active');
            $table->string('removed_reason', 500)->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'category_id']);
        });

        Schema::table('projects', function (Blueprint $table) {
            // An order: only this freelancer sees the project, until the client opens it to everyone
            $table->foreignId('service_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
            $table->foreignId('for_freelancer_id')->nullable()->after('service_id')->constrained('users')->cascadeOnDelete();
            $table->json('package')->nullable()->after('for_freelancer_id'); // as it was when ordered
        });

        Schema::table('invitations', function (Blueprint $table) {
            $table->string('decline_reason', 300)->nullable()->after('status');
        });

        // Finished jobs are part of the profile strength now
        FreelancerProfile::query()->lazyById(200)->each(fn (FreelancerProfile $profile) => app(ProfileStrength::class)->refresh($profile));
    }

    public function down(): void
    {
        Schema::table('invitations', fn (Blueprint $table) => $table->dropColumn('decline_reason'));
        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('service_id');
            $table->dropConstrainedForeignId('for_freelancer_id');
            $table->dropColumn('package');
        });
        Schema::dropIfExists('services');
    }
};

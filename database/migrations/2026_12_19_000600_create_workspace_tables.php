<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Modules 8–10: the project workspace, reviews, messages, notifications and account settings. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('milestones', function (Blueprint $table) {
            // status gains "changes": the client asked for changes to submitted work
            $table->text('submission_note')->nullable()->after('status');
            $table->text('change_note')->nullable()->after('submission_note');
            $table->timestamp('submitted_at')->nullable()->after('change_note');
            $table->timestamp('approved_at')->nullable()->after('submitted_at');
        });

        Schema::table('contracts', function (Blueprint $table) {
            $table->foreignId('ended_by')->nullable()->after('ended_at')->constrained('users')->nullOnDelete();
        });

        // Chat between the client and the freelancer of a project
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('freelancer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('contract_id')->nullable()->unique()->constrained()->nullOnDelete();
            // the last message each side has seen
            $table->unsignedBigInteger('client_read_id')->default(0);
            $table->unsignedBigInteger('freelancer_read_id')->default(0);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'freelancer_id']);
            $table->index(['client_id', 'last_message_at']);
            $table->index(['freelancer_id', 'last_message_at']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // null: a note from the site
            $table->text('body')->nullable();
            $table->timestamps();
            $table->index(['conversation_id', 'id']);
        });

        // Files shared in the workspace, with submitted work or in the chat
        Schema::create('contract_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('milestone_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('message_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 200);
            $table->string('path');
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });

        // What happened on a contract, for the Activity tab
        Schema::create('contract_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->json('data')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // Feedback when a contract ends: each side reviews the other once
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewee_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->unique(['contract_id', 'reviewer_id']);
            $table->index(['reviewee_id', 'created_at']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
        });

        Schema::table('email_otps', function (Blueprint $table) {
            // a code works only for what it was sent for: signup | login | email
            $table->string('purpose', 10)->default('signup')->after('user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('email_prefs')->nullable()->after('marketing_opt_in'); // which emails the person wants; null = all
            $table->boolean('two_factor')->default(false)->after('email_prefs'); // a code by email at every password log-in
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['email_prefs', 'two_factor']));
        Schema::table('email_otps', fn (Blueprint $table) => $table->dropColumn('purpose'));
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('contract_events');
        Schema::dropIfExists('contract_files');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::table('contracts', fn (Blueprint $table) => $table->dropConstrainedForeignId('ended_by'));
        Schema::table('milestones', fn (Blueprint $table) => $table->dropColumn(['submission_note', 'change_note', 'submitted_at', 'approved_at']));
    }
};

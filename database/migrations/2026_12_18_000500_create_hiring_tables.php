<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Module 5 (saved talent, invitations), 6 (proposals) and 7 (offers, contracts). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_freelancers', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();                        // the client
            $table->foreignId('freelancer_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['user_id', 'freelancer_id']);
        });

        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('freelancer_id')->constrained('users')->cascadeOnDelete();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending');   // pending | declined
            $table->timestamp('declined_at')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'freelancer_id']);
            $table->index(['freelancer_id', 'status']);
        });

        Schema::create('proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();                        // the freelancer
            $table->decimal('amount', 12, 2);                   // the whole price, or the rate per hour
            $table->char('currency', 3);
            $table->string('duration', 20);
            $table->date('start_date');
            $table->text('cover_letter');
            $table->text('screening_answer')->nullable();
            $table->string('status', 20)->default('active');    // active | withdrawn | hired
            $table->string('withdraw_reason', 100)->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            // Only the client sees these three.
            $table->timestamp('viewed_at')->nullable();
            $table->timestamp('shortlisted_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('proposal_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('path');                            // private disk
            $table->unsignedInteger('size');
            $table->timestamps();
        });

        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('proposal_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('freelancer_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('budget_type', 10);                 // fixed | hourly
            $table->char('currency', 3);
            $table->decimal('amount', 12, 2);                  // total, or rate per hour
            $table->unsignedTinyInteger('weekly_limit')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->text('scope');
            $table->text('message')->nullable();
            $table->json('milestones')->nullable();            // [{title, amount, due_on}] for fixed price
            $table->string('status', 20)->default('pending');  // pending | accepted | declined | withdrawn | closed
            $table->string('decline_reason', 300)->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
            $table->index(['project_id', 'status']);
            $table->index(['freelancer_id', 'status']);
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('freelancer_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('budget_type', 10);
            $table->char('currency', 3);
            $table->decimal('amount', 12, 2);
            $table->unsignedTinyInteger('weekly_limit')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->text('scope');
            $table->string('status', 20)->default('active');   // active | completed | cancelled
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
            $table->index(['client_id', 'status']);
            $table->index(['freelancer_id', 'status']);
        });

        Schema::create('milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('title', 120);
            $table->decimal('amount', 12, 2);
            $table->date('due_on')->nullable();
            $table->string('status', 20)->default('pending');  // pending | active | submitted | approved
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['milestones', 'contracts', 'offers', 'proposal_attachments', 'proposals', 'invitations', 'saved_freelancers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

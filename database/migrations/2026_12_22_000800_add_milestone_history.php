<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Every submission, change request and approval of a milestone, with the files of each submission, so the workspace
 * can show the whole back and forth. Also: formatted text (the editor) needs more room in portfolio descriptions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('milestone_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('milestone_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20); // submitted | changes | approved
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['milestone_id', 'id']);
        });

        Schema::table('contract_files', function (Blueprint $table) {
            $table->foreignId('milestone_update_id')->nullable()->after('milestone_id')->constrained()->nullOnDelete();
        });

        Schema::table('portfolio_items', function (Blueprint $table) {
            $table->text('description')->nullable()->change();
        });

        // What happened before this table existed: the last submission, and the open change request
        DB::table('milestones')->join('contracts', 'contracts.id', '=', 'milestones.contract_id')
            ->whereNotNull('milestones.submitted_at')
            ->select('milestones.*', 'contracts.client_id', 'contracts.freelancer_id')
            ->orderBy('milestones.id')
            ->each(function ($m) {
                $id = DB::table('milestone_updates')->insertGetId([
                    'milestone_id' => $m->id, 'user_id' => $m->freelancer_id, 'type' => 'submitted',
                    'note' => $m->submission_note, 'created_at' => $m->submitted_at,
                ]);
                DB::table('contract_files')->where('milestone_id', $m->id)->update(['milestone_update_id' => $id]);
                if ($m->status === 'changes' && $m->change_note) {
                    DB::table('milestone_updates')->insert([
                        'milestone_id' => $m->id, 'user_id' => $m->client_id, 'type' => 'changes', 'note' => $m->change_note, 'created_at' => $m->updated_at,
                    ]);
                }
                if ($m->status === 'approved' && $m->approved_at) {
                    DB::table('milestone_updates')->insert([
                        'milestone_id' => $m->id, 'user_id' => $m->client_id, 'type' => 'approved', 'note' => null, 'created_at' => $m->approved_at,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('contract_files', function (Blueprint $table) {
            $table->dropConstrainedForeignId('milestone_update_id');
        });
        Schema::dropIfExists('milestone_updates');
        Schema::table('portfolio_items', function (Blueprint $table) {
            $table->string('description', 1000)->nullable()->change();
        });
    }
};

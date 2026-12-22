<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Problems a client or a freelancer reports on a contract, with proof, for the iWork4Sindh team. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contract_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();          // who reported
            $table->foreignId('reported_user_id')->constrained('users')->cascadeOnDelete(); // the other side of the contract
            $table->string('reason', 30);
            $table->text('details');
            $table->string('status', 20)->default('new')->index();
            $table->text('admin_note')->nullable();                                    // the team's answer, shown to the reporter
            $table->foreignId('handled_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->index(['contract_id', 'user_id']);
        });

        Schema::create('contract_report_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_report_id')->constrained()->cascadeOnDelete();
            $table->string('name', 200);
            $table->string('path');
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_report_files');
        Schema::dropIfExists('contract_reports');
    }
};

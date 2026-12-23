<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The signed "Freelancing User Undertaking" of each side of a deal. The text of each version is in config/undertaking.php. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('undertakings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();                  // who signed
            $table->foreignId('proposal_id')->nullable()->constrained()->cascadeOnDelete();  // the freelancer's, signed with the bid
            $table->foreignId('contract_id')->nullable()->constrained()->cascadeOnDelete();  // both, once the contract starts
            $table->string('version', 20);
            $table->string('language', 2);                                                   // the one on the screen when signing
            $table->string('name', 120);
            $table->text('signature')->nullable();                                           // drawn: the lines of an SVG path; null = typed name
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('signed_at');
            $table->unique(['proposal_id', 'user_id']);
            $table->unique(['contract_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('undertakings');
    }
};

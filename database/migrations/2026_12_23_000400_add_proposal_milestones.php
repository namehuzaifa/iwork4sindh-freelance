<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A fixed-price bid can be split into milestones by the freelancer. The client accepts the bid as it is. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->json('milestones')->nullable()->after('currency'); // [{title, amount, due_on}]; null = one payment
        });
    }

    public function down(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->dropColumn('milestones');
        });
    }
};

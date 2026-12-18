<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Module 11: admins can hide a review and cancel a contract, each with a reason. An email-change code remembers its address. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->timestamp('hidden_at')->nullable()->after('comment');
            $table->string('hidden_reason', 500)->nullable()->after('hidden_at');
        });

        Schema::table('contracts', function (Blueprint $table) {
            $table->string('cancel_reason', 500)->nullable()->after('ended_by'); // only when an admin cancelled it
        });

        // The address an email-change code was sent to: the code proves that address and no other
        Schema::table('email_otps', function (Blueprint $table) {
            $table->string('target')->nullable()->after('purpose');
        });
    }

    public function down(): void
    {
        Schema::table('email_otps', function (Blueprint $table) {
            $table->dropColumn('target');
        });
        Schema::table('contracts', function (Blueprint $table) {
            $table->dropColumn('cancel_reason');
        });
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn(['hidden_at', 'hidden_reason']);
        });
    }
};

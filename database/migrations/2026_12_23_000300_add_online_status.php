<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Online status: a person can hide the green dot; signing out shows them offline at once.
 * A freelancer who is not available can give the date they are back.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('show_online')->default(true)->after('last_seen_at');
            $table->timestamp('signed_out_at')->nullable()->after('show_online');
        });
        Schema::table('freelancer_profiles', function (Blueprint $table) {
            $table->date('away_until')->nullable()->after('availability');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['show_online', 'signed_out_at']));
        Schema::table('freelancer_profiles', fn (Blueprint $table) => $table->dropColumn('away_until'));
    }
};

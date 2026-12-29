<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Admins can ask for a code from their email after the password (My account). Off until they turn it on. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', fn (Blueprint $table) => $table->boolean('two_factor')->default(false)->after('is_active'));
    }

    public function down(): void
    {
        Schema::table('admins', fn (Blueprint $table) => $table->dropColumn('two_factor'));
    }
};

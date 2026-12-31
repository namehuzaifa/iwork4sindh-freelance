<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 12)->default('pending')->index();   // pending, approved, rejected
            $table->string('document', 12);                              // cnic, passport
            $table->char('country_code', 2);                             // the country that issued it
            $table->text('full_name')->nullable();                       // encrypted, like the next two; emptied by identity:purge
            $table->text('number')->nullable();
            $table->text('birth_date')->nullable();
            $table->date('expires_on')->nullable();                      // null: a lifetime CNIC
            $table->char('number_key', 64)->index();                     // finds the same document on another account, cannot be read back
            $table->string('number_end', 4);
            $table->json('files')->nullable();                           // front, back, selfie => encrypted file on the private disk
            $table->string('consent', 500);                              // the sentence the person agreed to
            $table->string('ip_address', 45)->nullable();
            $table->json('reasons')->nullable();                         // why it was rejected
            $table->string('note', 1000)->nullable();                    // from the team to the person
            $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->index();
            $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('identity_verified_at')->nullable()->after('email_verified_at');
        });
        Schema::table('admins', function (Blueprint $table) {
            $table->boolean('checks_identity')->default(false)->after('role'); // a moderator who may open identity documents
        });
    }

    public function down(): void
    {
        Schema::table('admins', fn (Blueprint $table) => $table->dropColumn('checks_identity'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('identity_verified_at'));
        Schema::dropIfExists('identity_checks');
    }
};

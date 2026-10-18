<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PRIVACY: identity data kept apart from all platform activity.
 * Only the student-verification and identity-disclosure workflows
 * may read this table. Moderators and admins never see it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identity_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->unique()                 // one identity record per user
                  ->constrained()            // must point to a real user
                  ->cascadeOnDelete();       // delete the account and this goes too
            $table->string('reg_number_hash', 64)->nullable()->unique(); // keyed hash, never the real number
            $table->text('contact_email')->nullable();                   // encrypted, only if the student chooses
            $table->boolean('student_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identity_records');
    }
};

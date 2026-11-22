<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An OPTIONAL number a student chooses to leave so a counsellor can try to reach them if a high-risk safety alert is
 * raised. PRIVACY: encrypted, never shown to other students, and counsellors see it only through a logged action.
 * It is deleted with the account (cascade) and whenever the student removes it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emergency_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('phone');                 // encrypted
            $table->text('school');                // encrypted
            $table->timestamp('consented_at');
            $table->boolean('is_seed')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emergency_contacts');
    }
};

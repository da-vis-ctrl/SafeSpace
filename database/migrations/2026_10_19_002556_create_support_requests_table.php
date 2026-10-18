<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Anonymous counselling requests.
 * PRIVACY: the message is encrypted; identity is shared ONLY if the student chooses.
 * The workflow (statuses) is a PLACEHOLDER until the counselling office approves it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_requests', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('counsellor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('topic', 40);
            $table->text('message');                               // encrypted in the model
            $table->string('preferred_mode', 20);                  // in_person | phone | online
            $table->boolean('identity_disclosed')->default(false); // only true by the student's explicit choice
            $table->string('status', 20)->default('submitted');
            $table->string('priority', 10)->default('normal');
            $table->timestamp('scheduled_for')->nullable();
            $table->boolean('is_seed')->default(false);
            $table->timestamps();
            $table->index(['counsellor_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_requests');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Ask a counsellor": anonymous questions answered publicly by counsellors.
 *
 * PRIVACY: the question as the student wrote it (body) is seen only by the student and
 * counsellors. What other students see is the published version (public_question), which
 * the counsellor can edit to remove anything that could identify the student.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('counsellor_questions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('topic', 40)->nullable();
            $table->text('body');                         // encrypted, private
            $table->string('status', 20)->default('pending'); // pending, answered, declined
            $table->string('risk_level', 20)->default('NONE');
            $table->text('public_question')->nullable();  // shown to everyone once answered
            $table->text('answer')->nullable();
            $table->text('note_to_student')->nullable();  // encrypted, private (e.g. why it wasn't published)
            $table->foreignId('answered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'answered_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('counsellor_questions');
    }
};

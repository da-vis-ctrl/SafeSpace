<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Counselling requests: route by campus, and let the student and THEIR counsellor message each other.
 * CONFIDENTIAL: messages are encrypted and seen only by the student and the assigned counsellor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_requests', function (Blueprint $table) {
            $table->foreignId('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('risk_level', 10)->default('NONE');   // from the safety check, for routing only
            $table->timestamp('closed_at')->nullable();
        });

        Schema::create('support_request_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');                                // encrypted in the model
            $table->timestamps();
            $table->index(['support_request_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_request_messages');
        Schema::table('support_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('campus_id');
            $table->dropColumn(['risk_level', 'closed_at']);
        });
    }
};

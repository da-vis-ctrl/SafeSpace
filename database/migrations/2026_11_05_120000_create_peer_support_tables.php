<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Peer support: applications to become a peer supporter, public supporter/mentor profiles,
 * and one-to-one chats that a STUDENT always starts.
 *
 * PRIVACY: chat messages are encrypted and seen only by the two people in the chat.
 * A counsellor sees a single message only when the safety check flags it; a moderator sees
 * a single message only when someone in the chat reports it. Nobody browses chats.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peer_applications', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('motivation');                       // encrypted: why they want to help
            $table->text('experience')->nullable();           // encrypted: what they've been through (optional)
            $table->string('availability', 120)->nullable();
            $table->string('status', 20)->default('pending'); // pending | approved | declined | withdrawn
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('decision_note', 255)->nullable(); // shown to the student
            $table->boolean('is_seed')->default(false);
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('supporter_profiles', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('kind', 10)->default('peer');      // peer | mentor
            $table->string('display_name', 80)->nullable();   // OPTIONAL real name, only if they choose to share it
            $table->string('headline', 120);
            $table->text('story');                            // public: lived experience, in their words
            $table->string('credentials', 255)->nullable();   // mentors: as stated, checked by the counselling office
            $table->json('topics')->nullable();
            $table->boolean('accepting_chats')->default(true);
            $table->boolean('is_verified')->default(false);   // set ONLY by a counsellor
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->boolean('is_seed')->default(false);
            $table->timestamps();
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('supporter_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 10)->default('open');    // open | ended
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ended_at')->nullable();
            $table->boolean('blocked_by_student')->default(false);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('student_read_at')->nullable();
            $table->timestamp('supporter_read_at')->nullable();
            $table->boolean('is_seed')->default(false);
            $table->timestamps();
            $table->index(['student_id', 'status']);
            $table->index(['supporter_id', 'status']);
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');                              // encrypted in the model
            $table->string('risk_level', 10)->default('NONE');
            $table->boolean('is_seed')->default(false);
            $table->timestamps();
            $table->index(['conversation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('supporter_profiles');
        Schema::dropIfExists('peer_applications');
    }
};

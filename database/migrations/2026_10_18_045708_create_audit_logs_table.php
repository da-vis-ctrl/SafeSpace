<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only record of staff and system actions.
 * PRIVACY: never store post, journal, chat or request content here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()
                  ->constrained('users')->nullOnDelete(); // log survives if the staff account is deleted
            $table->string('action', 60);                  // e.g. POST_HIDDEN, ROLE_CHANGED
            $table->string('target_type', 60)->nullable(); // e.g. User, Post
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('reason', 255)->nullable();     // why, never private content
            $table->timestamp('created_at')->useCurrent();
            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
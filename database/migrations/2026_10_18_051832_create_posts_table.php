<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PRIVACY: posts link to the alias account (users), never to identity_records.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();                         // safe for URLs
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // deleted with the account
            $table->string('title', 150);
            $table->text('body');
            $table->string('status', 20)->default('visible');            // visible | hidden | removed
            $table->string('risk_level', 10)->default('NONE');           // set by the safety scorer later
            $table->boolean('is_seed')->default(false);
            $table->timestamps();
            $table->index(['room_id', 'status', 'created_at']);          // fast "latest visible posts in a room"
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
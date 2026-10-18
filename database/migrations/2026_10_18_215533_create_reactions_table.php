<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PRIVACY: only reaction COUNTS are ever shown, never who reacted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);                      // support | relate | hug
            $table->timestamps();
            $table->unique(['post_id', 'user_id', 'type']);  // each reaction once per student per post
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reactions');
    }
};
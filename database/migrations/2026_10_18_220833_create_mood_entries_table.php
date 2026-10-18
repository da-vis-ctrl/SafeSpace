<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PRIVACY: visible to the owner only. Notes are encrypted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mood_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('mood');            // 1 (very low) .. 5 (very good)
            $table->text('note')->nullable();               // encrypted in the model
            $table->date('entry_date');
            $table->boolean('is_seed')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'entry_date']);      // one check-in per day
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mood_entries');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PRIVATE, owner only (like the journal): a personal coping toolbox and a personal safety plan.
 * Everything is encrypted. Nobody else can open these, and they are never screened.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coping_items', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('text');                       // encrypted
            $table->timestamps();
        });

        Schema::create('safety_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('warning_signs')->nullable();  // all encrypted
            $table->text('coping_steps')->nullable();
            $table->text('distractions')->nullable();
            $table->text('people')->nullable();
            $table->text('professionals')->nullable();
            $table->text('safe_place')->nullable();
            $table->text('reasons')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('safety_plans');
        Schema::dropIfExists('coping_items');
    }
};

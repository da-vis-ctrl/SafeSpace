<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Which days of a guided programme a student has ticked off. Private to the student. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programme_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('programme', 40);
            $table->unsignedTinyInteger('day');
            $table->timestamp('done_at');
            $table->timestamps();
            $table->unique(['user_id', 'programme', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programme_progress');
    }
};

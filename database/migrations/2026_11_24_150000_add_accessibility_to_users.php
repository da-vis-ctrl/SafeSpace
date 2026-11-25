<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Comfort settings: text size, reduced motion and high contrast. Only the student sees or sets these. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('text_size', 10)->default('normal');   // normal | large | larger
            $table->boolean('reduce_motion')->default(false);
            $table->boolean('high_contrast')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['text_size', 'reduce_motion', 'high_contrast']);
        });
    }
};

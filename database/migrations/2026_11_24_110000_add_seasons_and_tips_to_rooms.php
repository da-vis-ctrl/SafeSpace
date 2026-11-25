<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seasonal rooms open only for a stretch of the year (exam weeks, HELB season), and counsellors can leave short tips
 * at the top of a room (or every room) from the counselling team.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->date('season_starts_on')->nullable();
            $table->date('season_ends_on')->nullable();
        });

        Schema::create('room_tips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->nullable()->constrained()->cascadeOnDelete();   // empty = shown in every room
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('body', 300);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_seed')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_tips');
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn(['season_starts_on', 'season_ends_on']);
        });
    }
};

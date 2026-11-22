<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 1. Students can post events with a poster. A moderator approves each one before it is public.
 *    approval: approved (the default, so staff events work as before) | pending | rejected
 * 2. Help directory entries can come from a PUBLIC source (a hotline's own page, a hospital listing)
 *    instead of the counselling office, and say where the details came from and when they were checked.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wellness_events', function (Blueprint $table) {
            $table->string('approval', 10)->default('approved')->index();
            $table->boolean('is_community')->default(false);              // posted by a student, not by staff
            $table->string('poster_path', 255)->nullable();               // private disk; served only through a checked route
            $table->string('poster_alt', 160)->nullable();                // describes the poster for screen readers
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 255)->nullable();               // shown to the student if rejected
        });

        Schema::table('wellness_resources', function (Blueprint $table) {
            $table->string('listing_basis', 10)->default('office');       // office | public
            $table->string('source_url', 255)->nullable();                // where the details were checked
            $table->date('last_checked_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('wellness_resources', function (Blueprint $table) {
            $table->dropColumn(['listing_basis', 'source_url', 'last_checked_on']);
        });

        Schema::table('wellness_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['approval', 'is_community', 'poster_path', 'poster_alt', 'reviewed_at', 'review_note']);
        });
    }
};

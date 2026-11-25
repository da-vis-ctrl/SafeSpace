<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An optional enquiries number for an event ("call to ask"). PRIVACY: for student-posted events it must be a club,
 * office or shared number (the poster ticks a box saying so), and a moderator sees it before the event goes public.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wellness_events', function (Blueprint $table) {
            $table->string('contact_phone', 20)->nullable();
            $table->string('contact_name', 60)->nullable();   // who answers, e.g. "Counselling office"
        });
    }

    public function down(): void
    {
        Schema::table('wellness_events', function (Blueprint $table) {
            $table->dropColumn(['contact_phone', 'contact_name']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Appointment booking. A booked session IS a counselling request (so the private chat, cancelling, the data export
 * and account deletion all keep working): the request is created already assigned to the chosen counsellor, with a time.
 *
 * slot_key makes double-booking impossible at the database level: one counsellor and one start time, unique while the
 * session is live, emptied when it is cancelled or finished.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('counsellor_profiles', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('display_name', 60);
            $table->string('title', 80)->nullable();
            $table->string('bio', 500)->nullable();
            $table->string('specialties', 160)->nullable();      // free text, e.g. "Exam stress, sleep, loneliness"
            $table->string('languages', 80)->nullable();         // e.g. "English, Kiswahili"
            $table->string('meeting_url', 255)->nullable();      // a Google Meet or Microsoft Teams link
            $table->string('office_note', 120)->nullable();      // where in-person sessions happen
            $table->json('modes');                               // online | phone | in_person
            $table->unsignedSmallInteger('session_minutes')->default(45);
            $table->unsignedSmallInteger('min_notice_hours')->default(12);
            $table->unsignedSmallInteger('max_days_ahead')->default(14);
            $table->boolean('is_listed')->default(false);
            $table->boolean('is_seed')->default(false);
            $table->timestamps();
        });

        Schema::create('counsellor_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');              // 1 Monday ... 7 Sunday
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
            $table->index(['user_id', 'weekday']);
        });

        Schema::create('counsellor_time_off', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('on_date');
            $table->timestamps();
            $table->unique(['user_id', 'on_date']);
        });

        Schema::table('support_requests', function (Blueprint $table) {
            $table->boolean('booked_directly')->default(false);
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->string('meeting_url', 255)->nullable();      // copied from the counsellor's profile at booking time
            $table->text('session_phone')->nullable();           // encrypted in the model; cleared when the session is over
            $table->string('slot_key', 40)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('support_requests', function (Blueprint $table) {
            $table->dropColumn(['booked_directly', 'duration_minutes', 'meeting_url', 'session_phone', 'slot_key']);
        });
        Schema::dropIfExists('counsellor_time_off');
        Schema::dropIfExists('counsellor_availabilities');
        Schema::dropIfExists('counsellor_profiles');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wellness events, and location details for the help directory.
 * PRIVACY: "I'm interested" is stored so a student can undo it, but only the COUNT is ever shown.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wellness_events', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('title', 120);
            $table->text('description');
            $table->string('category', 20)->default('workshop');   // workshop | group | activity | talk | other
            $table->string('location', 150);                       // a place on campus, or "Online"
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->foreignId('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('organiser_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_published')->default(true);
            $table->boolean('is_seed')->default(false);
            $table->timestamps();
            $table->index(['is_published', 'starts_at']);
        });

        Schema::create('event_interests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wellness_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['wellness_event_id', 'user_id']);
        });

        Schema::table('wellness_resources', function (Blueprint $table) {
            $table->string('service_type', 30)->nullable();        // helpline | counselling | therapy | hospital | clinic
            $table->string('address', 255)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('whatsapp', 40)->nullable();
            $table->string('opening_hours', 150)->nullable();
            $table->foreignId('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('wellness_resources', function (Blueprint $table) {
            $table->dropConstrainedForeignId('campus_id');
            $table->dropColumn(['service_type', 'address', 'latitude', 'longitude', 'whatsapp', 'opening_hours', 'verified_at']);
        });
        Schema::dropIfExists('event_interests');
        Schema::dropIfExists('wellness_events');
    }
};

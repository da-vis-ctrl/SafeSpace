<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Flags raised by the safety scorer.
 * PRIVACY: a flag never reveals identity by itself (CS-05). Journals are never screened (CS-07).
 * Events are closed only by a person, never automatically (CS-06).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('safety_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('source');                          // post | comment | support_request
            $table->string('level', 10);
            $table->unsignedSmallInteger('score');
            $table->string('status', 20)->default('open');     // open | acknowledged | closed
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->boolean('is_seed')->default(false);
            $table->timestamps();
            $table->index(['status', 'level']);                // fast counsellor queue
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('safety_events');
    }
};
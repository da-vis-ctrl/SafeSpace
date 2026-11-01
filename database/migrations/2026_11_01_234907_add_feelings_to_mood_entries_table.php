<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PRIVACY: feelings are health-related, so they are stored encrypted (see the MoodEntry model).
 * That is why the column is text, not json: encrypted data is just scrambled text.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mood_entries', function (Blueprint $table) {
            $table->text('feelings')->nullable()->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('mood_entries', function (Blueprint $table) {
            $table->dropColumn('feelings');
        });
    }
};
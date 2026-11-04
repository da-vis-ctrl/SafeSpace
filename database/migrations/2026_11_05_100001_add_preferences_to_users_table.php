<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Personal preferences. PRIVACY: campus is optional and never shown to other students.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('theme', 20)->default('forest');
            $table->string('color_mode', 10)->default('auto');   // auto | light | dark
            $table->string('locale', 5)->default('en');          // en | sw
            $table->foreignId('campus_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('campus_id');
            $table->dropColumn(['theme', 'color_mode', 'locale']);
        });
    }
};

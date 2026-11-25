<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "Someone I trust": one person a student can text with a single tap. PRIVATE and encrypted, like the rest of the plan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('safety_plans', function (Blueprint $table) {
            $table->text('trusted_name')->nullable();
            $table->text('trusted_phone')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('safety_plans', function (Blueprint $table) {
            $table->dropColumn(['trusted_name', 'trusted_phone']);
        });
    }
};

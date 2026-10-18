<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The safety lexicon. PLACEHOLDER terms only until the counselling office
 * supplies a reviewed lexicon (Gate C).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('safety_terms', function (Blueprint $table) {
            $table->id();
            $table->string('phrase', 120);                    // stored lower case
            $table->string('language', 10)->default('en');    // en | sw | sheng
            $table->string('level', 10);                      // LOW | MODERATE | HIGH | CRISIS
            $table->unsignedTinyInteger('weight')->default(1);
            $table->boolean('is_placeholder')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['phrase', 'language']);           // once per language
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('safety_terms');
    }
};
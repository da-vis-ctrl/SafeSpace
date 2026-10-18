<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Help resources, including crisis contacts.
 * SAFETY: is_verified becomes true ONLY after the counselling office confirms an item.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wellness_resources', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30);                       // emergency | counselling | self_help | article
            $table->string('title', 150);
            $table->string('description', 255)->nullable();
            $table->text('body')->nullable();                     // full text for self-help guides
            $table->string('phone', 40)->nullable();
            $table->string('url', 255)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->boolean('show_in_crisis_panel')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_seed')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wellness_resources');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('document', 40);              // terms | privacy | research_pilot
            $table->string('version', 20);               // e.g. 2026-10
            $table->timestamp('accepted_at');
            $table->timestamp('withdrawn_at')->nullable();
            $table->unique(['user_id', 'document', 'version']); // no duplicate acceptances
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consents');
    }
};
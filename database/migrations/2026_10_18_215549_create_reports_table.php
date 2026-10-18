<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reports on posts or comments. The reporter is visible to moderators only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->morphs('reportable');                    // reportable_type (post/comment) + reportable_id
            $table->string('reason', 30);                    // harassment | spam | harmful | personal_info | other
            $table->string('details', 500)->nullable();
            $table->string('status', 20)->default('open');   // open | actioned | dismissed
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->boolean('is_seed')->default(false);
            $table->timestamps();
            $table->unique(['reporter_id', 'reportable_type', 'reportable_id']); // no duplicate reports
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
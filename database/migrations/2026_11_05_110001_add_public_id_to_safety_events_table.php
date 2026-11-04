<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Staff pages address safety alerts by a random ID too, never the internal number. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('safety_events', function (Blueprint $table) {
            $table->ulid('public_id')->nullable()->unique();
        });

        foreach (DB::table('safety_events')->whereNull('public_id')->pluck('id') as $id) {
            DB::table('safety_events')->where('id', $id)->update(['public_id' => (string) Str::ulid()]);
        }
    }

    public function down(): void
    {
        Schema::table('safety_events', function (Blueprint $table) {
            $table->dropUnique(['public_id']);
            $table->dropColumn('public_id');
        });
    }
};

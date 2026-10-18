<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SafeSpace public account table.
 *
 * PRIVACY: this table deliberately holds NO real name, email or
 * registration number. Anything that could identify a real person
 * lives in identity_records (separate, encrypted, restricted).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();                                      // internal number, never shown in URLs
            $table->ulid('public_id')->unique();               // random ID safe to use in URLs (prevents IDOR)
            $table->string('alias', 40)->unique();             // e.g. CalmRiver42, also the login name
            $table->string('password');                        // hashed, never plain text
            $table->string('role', 20)->default('student');    // student, peer_supporter, counsellor, moderator, admin
            $table->string('status', 20)->default('active');   // active or suspended
            $table->boolean('is_seed')->default(false);        // true = scripted test data, wiped before the pilot
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();                              // created_at and updated_at
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
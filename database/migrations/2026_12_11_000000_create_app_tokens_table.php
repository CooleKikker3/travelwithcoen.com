<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Login tokens of the Android app, and the phone's id on stories written in the app. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('token', 64)->unique(); // sha256 of the token the phone keeps
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->uuid('client_uuid')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('articles', fn (Blueprint $table) => $table->dropColumn('client_uuid'));
        Schema::dropIfExists('app_tokens');
    }
};

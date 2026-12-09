<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Visitor country (from Cloudflare's CF-IPCountry header; the IP address itself is never stored). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_visits', function (Blueprint $table) {
            $table->string('country', 2)->default('');
        });
        Schema::table('site_visits', function (Blueprint $table) {
            $table->dropUnique(['date', 'path', 'source', 'device']);
            $table->unique(['date', 'path', 'source', 'device', 'country']);
        });
    }

    public function down(): void
    {
        Schema::table('site_visits', function (Blueprint $table) {
            $table->dropUnique(['date', 'path', 'source', 'device', 'country']);
            $table->dropColumn('country');
            $table->unique(['date', 'path', 'source', 'device']);
        });
    }
};

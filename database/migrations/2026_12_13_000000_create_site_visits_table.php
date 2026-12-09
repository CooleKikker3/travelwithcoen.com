<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Own visitor counter (no cookies, no personal data): only totals per day, page, source and device. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_visits', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('path');
            $table->string('source', 20);
            $table->string('device', 10);
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('visits')->default(0); // first page of a visit
            $table->unique(['date', 'path', 'source', 'device']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_visits');
    }
};

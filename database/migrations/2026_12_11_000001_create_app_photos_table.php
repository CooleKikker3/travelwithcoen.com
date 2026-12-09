<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Photos uploaded from the Android app: the phone's id → the stored file (so a retried upload is not stored twice). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_photos', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('path');
            $table->foreignId('gallery_item_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_photos');
    }
};

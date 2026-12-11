<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Updates on a piece of gear during the journey ("Na 500 km: nog steeds droog"), with 1–5 stars.
        Schema::create('gear_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_item_id')->constrained()->cascadeOnDelete();
            $table->date('reviewed_on');
            $table->unsignedTinyInteger('rating');
            $table->json('title');
            $table->json('body')->nullable();
            $table->string('photo')->nullable();
            $table->timestamps();
        });

        // Gear that was replaced on the road, optionally by another item.
        Schema::table('equipment_items', function (Blueprint $table) {
            // Product photo (whole, as a polaroid beside the title and on the card), next to the optional big cover photo.
            $table->string('product_image')->nullable();
            $table->date('replaced_on')->nullable();
            $table->foreignId('replaced_by_id')->nullable()->constrained('equipment_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('equipment_items', function (Blueprint $table) {
            $table->dropForeign(['replaced_by_id']);
        });
        Schema::table('equipment_items', function (Blueprint $table) {
            $table->dropColumn(['replaced_by_id', 'replaced_on', 'product_image']);
        });
        Schema::dropIfExists('gear_reviews');
    }
};

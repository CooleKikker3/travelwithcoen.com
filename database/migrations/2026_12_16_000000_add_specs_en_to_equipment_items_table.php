<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** English specifications of gear (the Dutch ones stay in `specs`); filled from the "Vertalingen" page. */
    public function up(): void
    {
        Schema::table('equipment_items', function (Blueprint $table) {
            $table->json('specs_en')->nullable()->after('specs');
        });
    }

    public function down(): void
    {
        Schema::table('equipment_items', function (Blueprint $table) {
            $table->dropColumn('specs_en');
        });
    }
};
